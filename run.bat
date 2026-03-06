@echo off
cd /d d:\sem\kir\Interlo

py -3 generator/build.py generator/template.html data/regions_ru.json data/routs_ru.json
py -3 generator/build.py generator/template.html data/regions_de.json data/routs_de.json
py -3 generator/build.py generator/template.html data/regions_en.json data/routs_en.json

copy /Y "ru\mezhdunarodnyj-pereezd\germanija-rossija\index.html" "index.html"

py -3 generator/build.py --sitemap

