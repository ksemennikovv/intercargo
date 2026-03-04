"""
SSG builder: template.html + regions2.json + routs2.json -> <region>/<url>/<type>/index.html

Приоритет: routs2.json перекрывает regions2.json при совпадении ключей.
Путь выходного файла: <region>/<url>/<type>/index.html

Usage:
    python generator/build.py
    python generator/build.py template.html regions2.json routs2.json
"""

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).parent.parent


def render(template: str, params: dict) -> tuple[str, list[str]]:
    missing = []

    def replacer(match):
        key = match.group(1)
        if key not in params:
            missing.append(key)
            return match.group(0)
        return str(params[key])

    rendered = re.sub(r"\{\{(\w+)\}\}", replacer, template)
    return rendered, missing


def main() -> None:
    args = sys.argv[1:]
    template_path = Path(args[0]) if len(args) > 0 else ROOT / "generator" / "template.html"
    regions_path  = Path(args[1]) if len(args) > 1 else ROOT / "data" / "regions_ru.json"
    routs_path    = Path(args[2]) if len(args) > 2 else ROOT / "data" / "routs_ru.json"

    for path in (template_path, regions_path, routs_path):
        if not path.exists():
            print(f"[ERROR] File not found: {path}")
            sys.exit(1)

    template = template_path.read_text(encoding="utf-8")
    regions  = json.loads(regions_path.read_text(encoding="utf-8"))
    routs    = json.loads(routs_path.read_text(encoding="utf-8"))

    # routs перекрывает regions
    route  = routs["routs"][0]
    params = {**regions, **route}

    region = route["region"]
    url    = route["url"]
    rtype  = route["type"]
    output_path = ROOT / region / rtype / url / "index.html"
    output_path.parent.mkdir(parents=True, exist_ok=True)

    params["canonical_path"] = f"/{region}/{rtype}/{url}/"

    html, missing = render(template, params)

    output_path.write_text(html, encoding="utf-8")

    print(f"[OK]  {regions_path.name} + {routs_path.name} -> {region}/{rtype}/{url}/index.html")
    if missing:
        print(f"[WARN] Unresolved: {', '.join(sorted(set(missing)))}")


if __name__ == "__main__":
    main()