"""
Layanan model SEWA (opsional) dengan FastAPI.

Laravel bisa menghitung model sendiri dari storage/app/model/sewa_model.json,
jadi layanan ini hanya diperlukan bila nanti model diganti dengan yang tidak
bisa dihitung di PHP (mis. CNN-LSTM).

Jalankan:
    uvicorn ml.service:app --port 8001
Lalu di .env Laravel:
    SEWA_MODEL_URL=http://127.0.0.1:8001/score
"""
import json
import math
import re
from collections import Counter
from pathlib import Path

from fastapi import FastAPI
from pydantic import BaseModel

MODEL = json.loads((Path(__file__).resolve().parent.parent / "ml/sewa_model.json").read_text())
TOKEN = re.compile(r"(?u)\b\w\w+\b")
app = FastAPI(title="SEWA model")


class Message(BaseModel):
    text: str  # teks yang SUDAH disamarkan oleh Laravel


@app.post("/score")
def score(msg: Message):
    tokens = TOKEN.findall(msg.text.lower())
    terms = tokens + [f"{a} {b}" for a, b in zip(tokens, tokens[1:])]
    counts = Counter(t for t in terms if t in MODEL["vocab"])
    w = {t: (1 + math.log(c)) * MODEL["vocab"][t][0] for t, c in counts.items()}
    norm = math.sqrt(sum(v * v for v in w.values())) or 1.0
    contrib = {t: v / norm * MODEL["vocab"][t][1] for t, v in w.items()}
    z = MODEL["intercept"] + sum(contrib.values())
    top = [t for t, c in sorted(contrib.items(), key=lambda x: -x[1]) if c > 0.3][:3]
    return {"p": 1 / (1 + math.exp(-z)), "top_terms": top, "version": MODEL["version"]}
