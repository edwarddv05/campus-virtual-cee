FROM python:3.12-slim AS base
WORKDIR /app
COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt
EXPOSE 8000
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]

FROM base AS ram
COPY requirements-onnx.txt ./
RUN pip install --no-cache-dir -r requirements-onnx.txt
ADD --checksum=sha256:dd476dd0c2514e9b9be83aeb3853fac0763e0bdf4a71645407587d77c48a2d88 https://huggingface.co/intfloat/multilingual-e5-small/resolve/614241f622f53c4eeff9890bdc4f31cfecc418b3/onnx/model_qint8_avx512_vnni.onnx /opt/e5/model.onnx
ADD --checksum=sha256:0b44a9d7b51c3c62626640cda0e2c2f70fdacdc25bbbd68038369d14ebdf4c39 https://huggingface.co/intfloat/multilingual-e5-small/resolve/614241f622f53c4eeff9890bdc4f31cfecc418b3/onnx/tokenizer.json /opt/e5/tokenizer.json
COPY app ./app

FROM base AS standard
COPY requirements-ml.txt ./
# INCLUIR_ML=no arma una imagen sin Sentence Transformers ni Torch (solo para CI o pruebas con embeddings "hash").
ARG INCLUIR_ML=si
RUN if [ "$INCLUIR_ML" = "si" ]; then pip install --no-cache-dir -r requirements-ml.txt; fi
COPY app ./app
