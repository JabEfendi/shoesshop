"""
Smart-mesh segmenter for SHOESHOP.ID shoe GLBs.

Usage (headless, from repo root):
  & "C:\\Program Files\\Blender Foundation\\Blender 5.2\\blender.exe" -b --python scripts/blender/smart_mesh.py -- --preview
  & "C:\\Program Files\\Blender Foundation\\Blender 5.2\\blender.exe" -b --python scripts/blender/smart_mesh.py -- --files "path/a.glb" "path/b.glb" --outdir "out" --preview

Output:
  <outdir>/<slug>-smart.glb
  <outdir>/<slug>.png            (with --preview)
  <outdir>/smart-mesh-report.json

The script merges UV-seam vertex splits, separates loose parts, assigns each
part to mesh_upper / mesh_sole / mesh_insole / mesh_laces / mesh_hardware,
joins each category, and renames both object and mesh data so three.js
GLTFLoader reads the expected mesh names.
"""

import argparse
import json
import math
import os
import re
import sys
from pathlib import Path

import bpy
import bmesh
from mathutils import Vector

REPO_ROOT = Path(__file__).resolve().parents[2]

PRODUCTS = [
    ("chelsea-boots", "chelsea boot.glb"),
    ("derby", "derby.glb"),
    ("docmart", "dockmart.glb"),
    ("loafers", "loafer.glb"),
    ("low derby", "low derby.glb"),
    ("moc toe", "moctoe.glb"),
    ("moc toe oxford", "moctoe oxford.glb"),
    ("monkey boots", "monkey boots.glb"),
]

CATEGORIES = [
    "mesh_upper",
    "mesh_sole",
    "mesh_insole",
    "mesh_laces",
    "mesh_hardware",
    "mesh_stitching",
]

CATEGORY_COLORS = {
    "mesh_upper": (0.52, 0.40, 0.28, 1.0),
    "mesh_sole": (0.32, 0.28, 0.62, 1.0),
    "mesh_insole": (0.86, 0.42, 0.56, 1.0),
    "mesh_laces": (0.18, 0.72, 0.78, 1.0),
    "mesh_hardware": (0.86, 0.24, 0.20, 1.0),
    "mesh_stitching": (0.95, 0.78, 0.22, 1.0),
}


def parse_args():
    argv = sys.argv
    argv = argv[argv.index("--") + 1:] if "--" in argv else []
    parser = argparse.ArgumentParser(description="Segment shoe GLBs into smart meshes.")
    parser.add_argument("--files", nargs="*", default=None, help="GLB files to process")
    parser.add_argument("--outdir", default=str(REPO_ROOT / "3d execute" / "smart-mesh-output"))
    parser.add_argument("--preview", dest="preview", action="store_true")
    parser.add_argument("--no-preview", dest="preview", action="store_false")
    parser.set_defaults(preview=True)
    return parser.parse_args(argv)


def slugify(text):
    return re.sub(r"[^a-z0-9]+", "-", text.lower()).strip("-")


def reset_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)


def mesh_objects():
    return [o for o in bpy.context.scene.objects if o.type == "MESH"]


def import_glb(path):
    bpy.ops.import_scene.gltf(filepath=str(path))
    meshes = mesh_objects()
    if not meshes:
        raise RuntimeError("no mesh imported from %s" % path)
    bpy.ops.object.select_all(action="DESELECT")
    for o in meshes:
        o.select_set(True)
    bpy.context.view_layer.objects.active = meshes[0]
    bpy.ops.object.parent_clear(type="CLEAR_KEEP_TRANSFORM")
    for o in list(bpy.context.scene.objects):
        if o.type == "EMPTY":
            bpy.data.objects.remove(o, do_unlink=True)


def merge_uv_splits(obj):
    bm = bmesh.new()
    bm.from_mesh(obj.data)
    bmesh.ops.remove_doubles(bm, verts=bm.verts, dist=1e-5)
    bm.to_mesh(obj.data)
    bm.free()
    obj.data.update()


def separate_loose(obj):
    bpy.ops.object.select_all(action="DESELECT")
    obj.select_set(True)
    bpy.context.view_layer.objects.active = obj
    bpy.ops.object.mode_set(mode="EDIT")
    bpy.ops.mesh.select_all(action="SELECT")
    bpy.ops.mesh.separate(type="LOOSE")
    bpy.ops.object.mode_set(mode="OBJECT")


def prepare_parts():
    for obj in list(mesh_objects()):
        merge_uv_splits(obj)
        separate_loose(obj)
    return mesh_objects()


def world_bbox(obj):
    mw = obj.matrix_world
    corners = [mw @ Vector(c) for c in obj.bound_box]
    mn = Vector((min(c.x for c in corners), min(c.y for c in corners), min(c.z for c in corners)))
    mx = Vector((max(c.x for c in corners), max(c.y for c in corners), max(c.z for c in corners)))
    return mn, mx


def norm_bbox(obj, gmn, gmx):
    mn, mx = world_bbox(obj)
    span = gmx - gmn
    span = Vector((span.x or 1.0, span.y or 1.0, span.z or 1.0))
    return {
        "x0": (mn.x - gmn.x) / span.x,
        "x1": (mx.x - gmn.x) / span.x,
        "y0": (mn.y - gmn.y) / span.y,
        "y1": (mx.y - gmn.y) / span.y,
        "z0": (mn.z - gmn.z) / span.z,
        "z1": (mx.z - gmn.z) / span.z,
    }


def span(nb, axis):
    return nb[axis + "1"] - nb[axis + "0"]


def center(nb, axis):
    return (nb[axis + "0"] + nb[axis + "1"]) / 2.0


def is_sole(nb):
    sx, sy, sz = span(nb, "x"), span(nb, "y"), span(nb, "z")
    if sy < 0.55 or nb["z1"] > 0.42:
        return False
    return sz <= 0.25 or nb["z0"] <= 0.05


def is_lace_region(nb, verts):
    if verts > 4000:
        return False
    if nb["z0"] < 0.35 or nb["z1"] < 0.45:
        return False
    if not (0.30 <= center(nb, "y") <= 0.80):
        return False
    if abs(center(nb, "x") - 0.5) > 0.22:
        return False
    sx, sy = span(nb, "x"), span(nb, "y")
    if sy > 0.40:
        return False
    if sy < 0.04 and sx > 0.25 and verts < 800:
        return False
    if sy >= 0.15 and sx >= 0.45 and verts < 1500:
        return False
    return True


def classify(parts):
    for obj in list(parts):
        if len(obj.data.vertices) < 5:
            parts.remove(obj)
            bpy.data.objects.remove(obj, do_unlink=True)

    living = [o for o in parts if len(o.data.vertices) >= 20]
    if not living:
        raise RuntimeError("no usable parts after merge/separate")

    gmn = Vector((math.inf, math.inf, math.inf))
    gmx = Vector((-math.inf, -math.inf, -math.inf))
    for obj in living:
        mn, mx = world_bbox(obj)
        gmn = Vector((min(gmn.x, mn.x), min(gmn.y, mn.y), min(gmn.z, mn.z)))
        gmx = Vector((max(gmx.x, mx.x), max(gmx.y, mx.y), max(gmx.z, mx.z)))

    info = {}
    for obj in parts:
        verts = len(obj.data.vertices)
        nb = norm_bbox(obj, gmn, gmx)
        if is_sole(nb):
            cat = "mesh_sole"
        elif is_lace_region(nb, verts):
            cat = "mesh_laces"
        else:
            cat = "mesh_upper"
        info[obj.name] = {"obj": obj, "name": obj.name, "verts": verts, "bbox": nb, "cat": cat}

    sole_parts = [d for d in info.values() if d["cat"] == "mesh_sole"]
    if len(sole_parts) >= 3:
        insole = max(sole_parts, key=lambda d: d["bbox"]["z1"])
        insole["cat"] = "mesh_insole"

    lace_parts = [d for d in info.values() if d["cat"] == "mesh_laces"]
    if lace_parts and max(d["verts"] for d in lace_parts) >= 300:
        for d in lace_parts:
            if d["verts"] < 200:
                d["cat"] = "mesh_hardware"

    return info, gmn, gmx


def join_categories(info):
    made = {}
    for cat in CATEGORIES:
        members = [d["obj"] for d in info.values() if d["cat"] == cat]
        if not members:
            continue
        bpy.ops.object.select_all(action="DESELECT")
        for obj in members:
            obj.select_set(True)
        bpy.context.view_layer.objects.active = members[0]
        if len(members) > 1:
            bpy.ops.object.join()
        obj = bpy.context.view_layer.objects.active
        obj.name = cat
        obj.data.name = cat
        made[cat] = obj
    return made


def assign_unique_materials(made):
    for cat, obj in made.items():
        base = None
        for slot in obj.material_slots:
            if slot.material:
                base = slot.material
                break
        if base is None:
            base = bpy.data.materials.new("mat_" + cat)
        mat = base.copy()
        mat.name = "mat_" + cat
        obj.data.materials.clear()
        obj.data.materials.append(mat)
        for poly in obj.data.polygons:
            poly.material_index = 0


def apply_transforms(objects):
    bpy.ops.object.select_all(action="DESELECT")
    for obj in objects:
        obj.select_set(True)
    bpy.context.view_layer.objects.active = objects[0]
    bpy.ops.object.transform_apply(location=True, rotation=True, scale=True)


def export_glb(made, path):
    bpy.ops.object.select_all(action="DESELECT")
    for obj in made.values():
        obj.select_set(True)
    bpy.context.view_layer.objects.active = next(iter(made.values()))
    bpy.ops.export_scene.gltf(
        filepath=str(path),
        export_format="GLB",
        use_selection=True,
        export_apply=True,
        export_yup=True,
        export_materials="EXPORT",
    )


def scene_bbox():
    mn = Vector((math.inf, math.inf, math.inf))
    mx = Vector((-math.inf, -math.inf, -math.inf))
    for obj in mesh_objects():
        bmn, bmx = world_bbox(obj)
        mn = Vector((min(mn.x, bmn.x), min(mn.y, bmn.y), min(mn.z, bmn.z)))
        mx = Vector((max(mx.x, bmx.x), max(mx.y, bmx.y), max(mx.z, bmx.z)))
    return mn, mx


def render_preview(made, path):
    scn = bpy.context.scene
    scn.render.engine = "BLENDER_WORKBENCH"
    scn.render.resolution_x = 900
    scn.render.resolution_y = 900
    scn.render.resolution_percentage = 100
    scn.render.image_settings.file_format = "PNG"
    scn.render.film_transparent = False
    scn.view_settings.view_transform = "Standard"

    shading = scn.display.shading
    shading.light = "STUDIO"
    shading.color_type = "OBJECT"
    shading.show_shadows = True
    shading.show_cavity = True
    shading.cavity_type = "BOTH"
    shading.curvature_ridge_factor = 1.0
    shading.curvature_valley_factor = 1.0
    shading.show_object_outline = True
    shading.background_type = "VIEWPORT"
    shading.background_color = (0.88, 0.88, 0.88)

    for cat, obj in made.items():
        obj.color = CATEGORY_COLORS.get(cat, (0.5, 0.5, 0.5, 1.0))

    mn, mx = scene_bbox()
    ctr = (mn + mx) * 0.5
    size = max(mx - mn)
    direction = Vector((1.0, -1.6, 0.85)).normalized()
    loc = ctr + direction * (size * 2.6 + 0.2)

    cam_data = bpy.data.cameras.new("PreviewCamera")
    cam = bpy.data.objects.new("PreviewCamera", cam_data)
    bpy.context.scene.collection.objects.link(cam)
    cam.location = loc
    cam.rotation_euler = (ctr - loc).to_track_quat("-Z", "Y").to_euler()
    cam_data.type = "ORTHO"
    cam_data.ortho_scale = size * 1.35
    scn.camera = cam

    scn.render.filepath = str(path)
    bpy.ops.render.render(write_still=True)
    bpy.data.objects.remove(cam, do_unlink=True)


def process(path, outdir, preview):
    reset_scene()
    import_glb(path)
    parts = prepare_parts()
    info, gmn, gmx = classify(parts)
    made = join_categories(info)
    assign_unique_materials(made)
    apply_transforms(list(made.values()))

    slug = slugify(Path(path).stem)
    out_glb = outdir / (slug + "-smart.glb")
    export_glb(made, out_glb)

    if preview:
        render_preview(made, outdir / (slug + ".png"))

    counts = {cat: 0 for cat in CATEGORIES}
    for d in info.values():
        counts[d["cat"]] += 1
    missing = [cat for cat, n in counts.items() if n == 0]

    detail = []
    for d in sorted(info.values(), key=lambda d: d["verts"], reverse=True):
        nb = d["bbox"]
        detail.append({
            "part": d["name"],
            "verts": d["verts"],
            "cat": d["cat"],
            "x": [round(nb["x0"], 3), round(nb["x1"], 3)],
            "y": [round(nb["y0"], 3), round(nb["y1"], 3)],
            "z": [round(nb["z0"], 3), round(nb["z1"], 3)],
        })

    print("=== %s ===" % Path(path).name)
    print("  parts in: %d  categories: %s" % (len(parts), counts))
    print("  missing: %s" % (", ".join(missing) if missing else "none"))
    print("  out: %s" % out_glb)

    return {
        "source": str(path),
        "output_glb": str(out_glb),
        "preview": str(outdir / (slug + ".png")) if preview else None,
        "parts": len(parts),
        "counts": counts,
        "missing": missing,
        "details": detail,
    }


def main():
    args = parse_args()
    outdir = Path(args.outdir).resolve()
    outdir.mkdir(parents=True, exist_ok=True)

    if args.files:
        files = [Path(f).resolve() for f in args.files]
    else:
        files = [REPO_ROOT / "public" / "assets" / "images" / "products" / folder / name for folder, name in PRODUCTS]

    reports = []
    for path in files:
        if not path.exists():
            print("SKIP missing: %s" % path)
            continue
        reports.append(process(path, outdir, args.preview))

    report_path = outdir / "smart-mesh-report.json"
    report_path.write_text(json.dumps(reports, indent=2), encoding="utf-8")
    print("WROTE %s" % report_path)


if __name__ == "__main__":
    main()
