# SAI Turismo — Módulo analítico invocado por Laravel. Lee una solicitud JSON por stdin y responde JSON por stdout; implementa recomendación por similitud y una proyección exploratoria.
import json
import sys
from datetime import date, timedelta
from sklearn.feature_extraction import DictVectorizer
from sklearn.metrics.pairwise import cosine_similarity
from sklearn.linear_model import LinearRegression
from sklearn.metrics import mean_absolute_error

# Ordena sugerencias candidatas; Laravel ya aplica presupuesto, capacidad y disponibilidad antes de llamarlo.
def recommend(p):
    items = p["items"]
    if not items:
        return {"ranked": []}
    # Transforma categorías discretas en vectores de características mediante DictVectorizer.
    vec = DictVectorizer()
    rows = [{"category=" + x["category"]: 1.0} for x in items]
    target = {"category=" + k: 1.0 for k in p["interests"]}
    matrix = vec.fit_transform(rows + [target])
    # Calcula similitud de coseno entre cada servicio y el perfil de intereses; no es entrenamiento con historial individual.
    values = cosine_similarity(matrix[:-1], matrix[-1:]).ravel()
    # Desempata por precio e ID para generar un orden reproducible.
    order = sorted(range(len(items)), key=lambda i: (-values[i], items[i]["price"], items[i]["id"]))
    return {"ranked": [{"id": items[i]["id"], "rank": r, "score": round(float(values[i]), 4)} for r, i in enumerate(order)]}

# Estima consultas futuras con regresión lineal a partir de días observados, no reservas ni ventas.
def forecast(p):
    rows = sorted(p["series"], key=lambda r:r["day"])
    # No devuelve una proyección si faltan 14 observaciones diarias.
    if len(rows) < 14:
        return {"status":"insufficient"}
    # Representa cada fecha por el número de días transcurridos desde la primera observación.
    start = date.fromisoformat(rows[0]["day"])
    x = [[(date.fromisoformat(r["day"]) - start).days] for r in rows]
    y = [int(r["total"]) for r in rows]
    # Separa cronológicamente aproximadamente el 75 % inicial para entrenamiento y el restante para evaluar MAE.
    split = max(1,int(len(y)*.75))
    model = LinearRegression().fit(x[:split],y[:split])
    mae = mean_absolute_error(y[split:],model.predict(x[split:]).clip(min=0))
    # Reentrena con todas las observaciones después de calcular el error de validación.
    model.fit(x,y)
    # Proyecta los siete días siguientes y evita predicciones negativas.
    future = [[x[-1][0]+i] for i in range(1,8)]
    return {"status":"ok","mae":round(float(mae),2),"predictions":[{"day":str(start+timedelta(days=t[0])),"views":round(max(0,float(v)),1)} for t,v in zip(future,model.predict(future))],"message":"Proyección exploratoria de días con consultas observadas, no reservas ni demanda total. MAE en tramo temporal reservado; sin intervalos de confianza."}

# Entrada CLI: selecciona el modo recibido y escribe exclusivamente el resultado serializado.
if __name__ == "__main__":
    payload=json.load(sys.stdin)
    print(json.dumps(recommend(payload) if payload["mode"]=="recommend" else forecast(payload)))
