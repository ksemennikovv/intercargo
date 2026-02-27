@echo off
cd /d d:\sem\kir\Interlo

py -3 generator/build2.py generator/template2.html data/regions2.json  data/routs2.json
py -3 generator/build2.py generator/template2.html data/regions_de.json data/routs2_de.json
py -3 generator/build2.py generator/template2.html data/regions_en.json data/routs2_en.json