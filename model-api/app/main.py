from contextlib import asynccontextmanager
from pathlib import Path
import joblib
import pandas as pd
from fastapi import Depends, FastAPI, HTTPException, status

from app.auth import verify_api_key
from app.config import settings
from app.schemas import PredictRequest, PredictResponse

ml_models: dict = {}

FEATURE_ORDER = [
    "luas_tanah_m2",
    "luas_bangunan_m2",
    "kamar_tidur",
    "kamar_mandi",
    "garasi",
    "latitude",
    "longitude",
    "ketinggian_mdpl",
]


@asynccontextmanager
async def lifespan(app: FastAPI):
    model_file = Path(settings.model_path)
    if model_file.exists():
        ml_models["model"] = joblib.load(model_file)
    else:
        ml_models["model"] = None
    yield
    ml_models.clear()


app = FastAPI(
    title="Bandung House Price Prediction API",
    version="1.0.0",
    lifespan=lifespan,
)


@app.get("/health")
async def health_check():
    return {
        "status": "ok",
        "model_loaded": ml_models.get("model") is not None,
    }


@app.post("/predict", response_model=PredictResponse, dependencies=[Depends(verify_api_key)])
async def predict(payload: PredictRequest):
    model = ml_models.get("model")
    if model is None:
        raise HTTPException(
            status_code=status.HTTP_503_SERVICE_UNAVAILABLE,
            detail="Model belum dimuat.",
        )

    input_df = pd.DataFrame([payload.model_dump()])[FEATURE_ORDER]
    prediction = float(model.predict(input_df)[0])
    return PredictResponse(predicted_price=prediction)
