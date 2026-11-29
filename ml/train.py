"""
Melatih model SEWA dari dataset/spam_sms.csv.

Langkah (sesuai laporan bagian 2.6):
1. Samarkan data pribadi (fungsi yang sama dengan layanan Laravel).
2. Rapikan teks dan buang pesan ganda.
3. Bagi 80% latih, 20% uji (stratified).
4. Bandingkan Regresi Logistik, Linear SVM, Complement Naive Bayes.
5. Ekspor Regresi Logistik ke JSON agar bisa dibaca Laravel tanpa Python.

Jalankan dari folder repo:
    pip install -r ml/requirements.txt
    python ml/train.py
"""
import json
import re
import sys
from datetime import date
from pathlib import Path

import pandas as pd
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import precision_recall_fscore_support, accuracy_score
from sklearn.model_selection import train_test_split
from sklearn.naive_bayes import ComplementNB
from sklearn.svm import LinearSVC

ROOT = Path(__file__).resolve().parent.parent
DATA = ROOT / "dataset" / "spam_sms.csv"
OUT_MODEL = ROOT / "ml" / "sewa_model.json"
OUT_METRICS = ROOT / "ml" / "metrics.json"
VERSION = "v0.2"

# Regex penyamaran: HARUS sama dengan app/Services/MessageMasker.php
EMAIL = re.compile(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}")
PHONE = re.compile(r"(?:\+62|62|0)8[0-9][0-9\s-]{6,13}[0-9]")
ACCOUNT = re.compile(r"\b[0-9][0-9\s-]{8,20}[0-9]\b")


def mask(text: str) -> str:
    text = EMAIL.sub(" tokenemail ", text)
    text = PHONE.sub(" tokennomor ", text)
    text = ACCOUNT.sub(" tokenrekening ", text)
    return text


def clean(text: str) -> str:
    text = mask(str(text)).lower()
    return re.sub(r"\s+", " ", text).strip()


def main() -> int:
    df = pd.read_csv(DATA, encoding="latin-1")[["v1", "v2"]]
    df.columns = ["label", "text"]
    total_awal = len(df)
    df["text"] = df["text"].map(clean)
    df = df.drop_duplicates(subset="text")
    y = (df["label"] == "spam").astype(int)

    X_train, X_test, y_train, y_test = train_test_split(
        df["text"], y, test_size=0.2, random_state=42, stratify=y
    )

    # Fitur kata 1-2 gram. Pola token sama dengan ModelScorer.php.
    vec = TfidfVectorizer(
        lowercase=True, token_pattern=r"(?u)\b\w\w+\b", ngram_range=(1, 2),
        sublinear_tf=True, min_df=2, max_features=6000,
    )
    Xtr = vec.fit_transform(X_train)
    Xte = vec.transform(X_test)

    models = {
        "Regresi Logistik": LogisticRegression(C=10, max_iter=2000, class_weight="balanced"),
        "Linear SVM": LinearSVC(C=1.0, class_weight="balanced"),
        "Complement Naive Bayes": ComplementNB(alpha=0.3),
    }
    hasil = {}
    for nama, m in models.items():
        m.fit(Xtr, y_train)
        pred = m.predict(Xte)
        p, r, f, _ = precision_recall_fscore_support(y_test, pred, average="binary")
        hasil[nama] = {
            "presisi": round(float(p), 3), "recall": round(float(r), 3),
            "f1": round(float(f), 3), "akurasi": round(float(accuracy_score(y_test, pred)), 3),
        }
        print(f"{nama:24s} presisi={p:.3f} recall={r:.3f} f1={f:.3f}")

    lr = models["Regresi Logistik"]
    vocab = {term: [round(float(vec.idf_[i]), 5), round(float(lr.coef_[0][i]), 5)]
             for term, i in vec.vocabulary_.items()}
    OUT_MODEL.parent.mkdir(parents=True, exist_ok=True)
    OUT_MODEL.write_text(json.dumps({
        "version": VERSION,
        "dataset": "SMS Spam Collection (spam_sms.csv, bahasa Inggris)",
        "trained_at": date.today().isoformat(),
        "algorithm": "TF-IDF kata 1-2 gram + Regresi Logistik",
        "intercept": round(float(lr.intercept_[0]), 5),
        "vocab": vocab,
    }, ensure_ascii=False))

    OUT_METRICS.write_text(json.dumps({
        "version": VERSION, "dataset": "spam_sms.csv",
        "baris_awal": total_awal, "baris_setelah_dedup": int(len(df)),
        "data_latih": int(len(X_train)), "data_uji": int(len(X_test)),
        "proporsi_spam": round(float(y.mean()), 3),
        "hasil": hasil, "dipakai_aplikasi": "Regresi Logistik",
    }, indent=2, ensure_ascii=False))
    print(f"Model disimpan ke {OUT_MODEL.relative_to(ROOT)}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
