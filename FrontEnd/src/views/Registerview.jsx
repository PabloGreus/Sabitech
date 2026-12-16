import { useState } from "react";
import "../css/Login.css";

const REGISTER_ENDPOINT = "http://localhost:8080/api/register/solicitar";

export default function Register({ onCodigoEnviado, onIrALogin }) {
  const [nombre, setNombre] = useState("");
  const [correo, setCorreo] = useState("");
  const [contrasena, setContrasena] = useState("");
  const [error, setError] = useState("");
  const [enviando, setEnviando] = useState(false);

  const enviar = async (e) => {
    e.preventDefault();
    setError("");
    setEnviando(true);
    try {
      const res = await fetch(REGISTER_ENDPOINT, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ nombre, correo, contraseña: contrasena }),
      });
      const data = await res.json().catch(() => ({}));

      if (!res.ok) {
        const detalle = data.errors
          ? Object.values(data.errors).flat().join(" ")
          : data.message;
        throw new Error(detalle || `Error ${res.status}`);
      }

      // El usuario aún no existe en la BD: solo avisamos de que se envió el código
      onCodigoEnviado?.(correo);
    } catch (err) {
      setError(
        err instanceof TypeError
          ? "No hay conexión con el servidor."
          : err.message,
      );
    } finally {
      setEnviando(false);
    }
  };

  return (
    <form className="login" onSubmit={enviar}>
      <h2>Crear cuenta</h2>

      {error && (
        <p className="login-error" role="alert">
          {error}
        </p>
      )}

      <label htmlFor="nombre">Nombre</label>
      <input
        id="nombre"
        type="text"
        autoComplete="name"
        required
        value={nombre}
        onChange={(e) => setNombre(e.target.value)}
      />

      <label htmlFor="correo">Correo electrónico</label>
      <input
        id="correo"
        type="email"
        autoComplete="email"
        required
        value={correo}
        onChange={(e) => setCorreo(e.target.value)}
      />

      <label htmlFor="contrasena">Contraseña</label>
      <input
        id="contrasena"
        type="password"
        autoComplete="new-password"
        required
        value={contrasena}
        onChange={(e) => setContrasena(e.target.value)}
      />

      <button type="submit" disabled={enviando}>
        {enviando ? "Registrando…" : "Registrarse"}
      </button>
      <p>
        ¿Ya tienes cuenta?{" "}
        <button type="button" onClick={onIrALogin}>
          Inicia sesión
        </button>
      </p>
    </form>
  );
}
