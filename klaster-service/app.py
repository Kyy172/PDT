from typing import Any, Dict, List, Optional
import numpy as np
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel
from sklearn.cluster import KMeans
from sklearn.decomposition import PCA
from sklearn.metrics import silhouette_score
from sklearn.preprocessing import StandardScaler

app = FastAPI(title="SIM-KLASTER SMK ML Service", version="1.0.0")


class ClusterRequest(BaseModel):
    ids: List[str]
    features: List[List[float]]
    feature_names: List[str]
    k: Optional[int] = None
    auto_k: bool = True
    min_k: int = 2
    max_k: int = 6


@app.get("/health")
def health() -> Dict[str, str]:
    return {"status": "ok", "service": "klaster-service"}


@app.post("/cluster")
def run_cluster(req: ClusterRequest) -> Dict[str, Any]:
    n = len(req.features)
    if n < 3:
        raise HTTPException(status_code=422, detail="Minimal 3 sampel diperlukan untuk klasterisasi.")
    if len(req.ids) != n:
        raise HTTPException(status_code=422, detail="Panjang ids dan features harus sama.")

    X = np.array(req.features, dtype=float)
    scaler = StandardScaler()
    X_scaled = scaler.fit_transform(X)

    max_k_valid = min(req.max_k, n - 1)
    min_k_valid = min(req.min_k, max_k_valid)
    if max_k_valid < 2:
        raise HTTPException(status_code=422, detail="Jumlah sampel tidak mencukupi untuk k >= 2.")

    elbow: Dict[str, Dict[str, float]] = {}
    best_k = req.k if (not req.auto_k and req.k is not None) else min_k_valid
    best_sil = -1.0

    if req.auto_k or req.k is None:
        for candidate_k in range(min_k_valid, max_k_valid + 1):
            km = KMeans(n_clusters=candidate_k, random_state=42, n_init=10)
            labels_c = km.fit_predict(X_scaled)
            sil = float(silhouette_score(X_scaled, labels_c, sample_size=min(n, 500), random_state=42))
            elbow[str(candidate_k)] = {
                "inertia": round(float(km.inertia_), 4),
                "silhouette": round(sil, 4),
            }
            if sil > best_sil:
                best_sil = sil
                best_k = candidate_k
    else:
        best_k = max(2, min(best_k, n - 1))

    final_km = KMeans(n_clusters=best_k, random_state=42, n_init=10)
    labels = final_km.fit_predict(X_scaled)
    silhouette = float(silhouette_score(X_scaled, labels, sample_size=min(n, 500), random_state=42))

    # Jarak Euclidean ke centroid pada ruang terstandarisasi
    centers = final_km.cluster_centers_
    distances = np.linalg.norm(X_scaled - centers[labels], axis=1)

    # Proyeksi PCA 2D
    n_components = min(2, X_scaled.shape[1])
    pca = PCA(n_components=n_components, random_state=42)
    coords = pca.fit_transform(X_scaled)
    if n_components == 1:
        coords = np.column_stack([coords[:, 0], np.zeros(n)])

    centroids: List[Dict[str, Any]] = []
    for c_idx in range(best_k):
        mask = labels == c_idx
        subset = X[mask]
        mean_vals = subset.mean(axis=0) if len(subset) > 0 else np.zeros(X.shape[1])
        centroid_map = {
            name: round(float(val), 4)
            for name, val in zip(req.feature_names, mean_vals)
        }
        centroids.append({
            "klaster_no": int(c_idx),
            "member_count": int(mask.sum()),
            "centroid": centroid_map,
        })

    assignments = []
    for i in range(n):
        assignments.append({
            "id": req.ids[i],
            "klaster_no": int(labels[i]),
            "jarak_ke_centroid": round(float(distances[i]), 4),
            "pca_x": round(float(coords[i, 0]), 4),
            "pca_y": round(float(coords[i, 1]), 4),
        })

    return {
        "engine": "python",
        "k": int(best_k),
        "silhouette": round(silhouette, 4),
        "inertia": round(float(final_km.inertia_), 4),
        "elbow": elbow,
        "centroids": centroids,
        "assignments": assignments,
    }
