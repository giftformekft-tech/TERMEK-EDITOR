U²-Net kis változata (`u2netp`), Apache License 2.0, Xuebin Qin és társai:
https://github.com/xuebinqin/U-2-Net

A „Háttér törlése” használja a vevő böngészőjében (`assets/js/ai-cutout.js`), a fotó nem kerül
a szerverre. A `model.json` a hálózat műveleteinek listája, a `weights.bin` a súlyok 16 bites
lebegőpontos számokként. Forrás: az `@rmbg/model-u2netp` 0.0.1 npm-csomag `u2netp.onnx` fájlja.
Átalakítás: `python3 tools/convert-u2netp.py u2netp.onnx assets/models/u2netp`
