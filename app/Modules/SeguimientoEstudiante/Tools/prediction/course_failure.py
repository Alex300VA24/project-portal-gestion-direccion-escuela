"""Calcula el piloto por lotes. Recibe variables académicas sin identidad ni contactos."""

import json
import sys
from collections import Counter, defaultdict
from time import perf_counter

import numpy as np
import sklearn
from sklearn.impute import SimpleImputer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import average_precision_score, brier_score_loss
from sklearn.pipeline import make_pipeline
from sklearn.preprocessing import StandardScaler


def variables(rows):
    return np.asarray(
        [[row["grade"], row["attempt"], row["absence"], row["absence"] is None] for row in rows],
        dtype=float,
    )


def ranking(scores, capacity):
    return np.argsort(-scores, kind="stable")[:capacity]


def metrics(labels, scores, capacity):
    selected = ranking(scores, capacity)
    detected = int(labels[selected].sum())
    return {
        "averagePrecision": float(average_precision_score(labels, scores)),
        "brier": float(brier_score_loss(labels, scores)),
        "detected": detected,
        "precision": detected / len(selected),
        "recall": detected / int(labels.sum()),
    }


def historical_frequency(training, test):
    overall = sum(row["label"] for row in training) / len(training)
    count = Counter(row["course"] for row in training)
    failed = Counter(row["course"] for row in training if row["label"])
    return np.asarray([
        failed[row["course"]] / count[row["course"]] if count[row["course"]] >= 10 else overall
        for row in test
    ])


def calibration(labels, scores):
    bins = np.minimum((scores * 5).astype(int), 4)
    return [
        {
            "from": index / 5,
            "to": (index + 1) / 5,
            "count": int((bins == index).sum()),
            "predicted": float(scores[bins == index].mean()),
            "observed": float(labels[bins == index].mean()),
        }
        for index in range(5) if (bins == index).any()
    ]


def run(periods, capacity):
    result = {"status": "insuficiente", "sklearn": sklearn.__version__}
    closed = [period for period in periods if period["closed"]]
    if len(closed) < 3:
        return result | {"reason": "periodos"}

    train = [row for period in closed[:-2] for row in period["rows"] if row["label"] is not None]
    validation, test = [
        [row for row in period["rows"] if row["label"] is not None] for period in closed[-2:]
    ]
    datasets = {"train": train, "validation": validation, "test": test}
    counts = {
        name: {"passed": sum(row["label"] == 0 for row in rows),
               "failed": sum(row["label"] == 1 for row in rows)}
        for name, rows in datasets.items()
    }
    result |= {"counts": counts, "split": {
        "train": [period["period"] for period in closed[:-2]],
        "validation": closed[-2]["period"],
        "test": closed[-1]["period"],
    }}
    # Umbral inicial de viabilidad. La suficiencia estadística se revisa antes de activar el piloto.
    if any(min(count.values()) < 10 for count in counts.values()):
        return result | {"reason": "clases"}

    train_x, validation_x, test_x = [variables(rows) for rows in datasets.values()]
    train_y, validation_y, test_y = [
        np.asarray([row["label"] for row in rows], dtype=int) for rows in datasets.values()
    ]
    best = None
    for regularization in (0.1, 1.0, 10.0):
        candidate = make_pipeline(
            SimpleImputer(strategy="median", keep_empty_features=True),
            StandardScaler(),
            LogisticRegression(C=regularization, solver="lbfgs", max_iter=400),
        )
        candidate.fit(train_x, train_y)
        validation_scores = candidate.predict_proba(validation_x)[:, 1]
        hits = int(validation_y[ranking(validation_scores, capacity)].sum())
        quality = (hits, average_precision_score(validation_y, validation_scores))
        if best is None or quality > best[0]:
            best = (quality, candidate, regularization)

    _, model, regularization = best
    started = perf_counter()
    scores = model.predict_proba(test_x)[:, 1]
    result |= {
        "status": "evaluado",
        "regularization": regularization,
        "scoringMs": (perf_counter() - started) * 1000,
        "testedCapacity": min(capacity, len(test)),
        "metrics": {
            "logistic": metrics(test_y, scores, capacity),
            "historical": metrics(test_y, historical_frequency(train, test), capacity),
        },
        "calibration": calibration(test_y, scores),
    }

    if not periods[-1]["closed"]:
        scoring_rows = periods[-1]["rows"]
        groups = defaultdict(lambda: defaultdict(int))
        scoring_ms = None
        if scoring_rows:
            scoring_x = variables(scoring_rows)
            started = perf_counter()
            predictions = model.predict_proba(scoring_x)[:, 1]
            scoring_ms = (perf_counter() - started) * 1000
            for index in ranking(predictions, capacity):
                row = scoring_rows[index]
                groups[row["course"]][row["section"]] += 1
        result["shadow"] = {
            "scored": len(scoring_rows),
            "selected": min(capacity, len(scoring_rows)),
            "scoringMs": scoring_ms,
            "bySection": groups,
        }
    return result


if __name__ == "__main__":
    payload = json.load(sys.stdin)
    json.dump(run(payload["periods"], payload["capacity"]), sys.stdout, allow_nan=False)
