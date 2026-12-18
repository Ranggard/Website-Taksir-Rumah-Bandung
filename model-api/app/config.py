from pydantic_settings import BaseSettings, SettingsConfigDict


class Settings(BaseSettings):
    ml_api_key: str = ""
    model_path: str = "models/model.pkl"

    model_config = SettingsConfigDict(
        env_file=".env",
        env_file_encoding="utf-8",
        extra="ignore",
    )


settings = Settings()
