"""Inferencia multilingüe E5 en CPU con los pesos INT8 incluidos en la imagen."""

from os import environ
from pathlib import Path
from threading import Lock

import numpy as np
import onnxruntime as ort
from tokenizers import Tokenizer


class EmbeddingsE5Onnx:
    def __init__(self, nombre: str):
        if nombre != "intfloat/multilingual-e5-small":
            raise ValueError("El perfil ONNX incluye únicamente intfloat/multilingual-e5-small")

        carpeta = Path(environ.get("E5_ONNX_DIR", "/opt/e5"))
        self.tokenizer = Tokenizer.from_file(str(carpeta / "tokenizer.json"))
        self.tokenizer.enable_truncation(max_length=512)
        self.tokenizer.enable_padding(pad_id=1, pad_token="<pad>")

        opciones = ort.SessionOptions()
        opciones.intra_op_num_threads = 2
        opciones.enable_cpu_mem_arena = False
        opciones.enable_mem_pattern = False
        opciones.add_session_config_entry("session.intra_op.allow_spinning", "0")
        self.sesion = ort.InferenceSession(str(carpeta / "model.onnx"), opciones, providers=["CPUExecutionProvider"])
        self.entradas = {entrada.name for entrada in self.sesion.get_inputs()}
        self.candado = Lock()

    def codificar(self, textos: list[str], es_consulta: bool = False) -> list[list[float]]:
        prefijo = "query: " if es_consulta else "passage: "
        resultado = []
        for inicio in range(0, len(textos), 4):
            lote = textos[inicio : inicio + 4]
            # Acota la memoria cuando una consulta coincide con la ingesta de Moodle.
            with self.candado:
                tokens = self.tokenizer.encode_batch([prefijo + texto.strip() for texto in lote])
                mascara = np.asarray([token.attention_mask for token in tokens], dtype=np.int64)
                entradas = {
                    "input_ids": np.asarray([token.ids for token in tokens], dtype=np.int64),
                    "attention_mask": mascara,
                }
                if "token_type_ids" in self.entradas:
                    entradas["token_type_ids"] = np.zeros_like(mascara)
                ocultos = self.sesion.run(["last_hidden_state"], entradas)[0]
                vectores = (ocultos * mascara[:, :, None].astype(np.float32)).sum(axis=1)
                vectores /= np.linalg.norm(vectores, axis=1, keepdims=True)
                resultado.extend(vectores.tolist())
        return resultado
