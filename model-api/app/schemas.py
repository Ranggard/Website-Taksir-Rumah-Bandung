from pydantic import BaseModel, Field


class PredictRequest(BaseModel):
    luas_tanah_m2: float = Field(..., gt=0, description="Luas tanah dalam m2")
    luas_bangunan_m2: float = Field(..., gt=0, description="Luas bangunan dalam m2")
    kamar_tidur: int = Field(..., ge=0, description="Jumlah kamar tidur")
    kamar_mandi: int = Field(..., ge=0, description="Jumlah kamar mandi")
    garasi: int = Field(..., ge=0, description="Kapasitas garasi")
    latitude: float = Field(..., description="Koordinat latitude")
    longitude: float = Field(..., description="Koordinat longitude")
    ketinggian_mdpl: float = Field(..., description="Ketinggian wilayah (mdpl)")


class PredictResponse(BaseModel):
    predicted_price: float
