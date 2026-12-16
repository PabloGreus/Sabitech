import { useState } from "react";
import "../css/Login.css";

const VERIFY_ENDPOINT = "http://localhost:8080/api/register/verificar";

export default function VerifyEmail({ correo, onVerificado, onVolver }) {
  const [codigo, setCodigo] = useState("");
  const [error, setError] = useState("");
  const [enviando, setEnviando] = useState(false);

  const enviar = async (e) => {
    e.preventDefault();
    setError("");
    setEnviando(true);
    try {
      const res = await fetch(VERIFY_ENDPOINT, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ correo, codigo }),
      });
      const data = await res.json().catch(() => ({}));

      if (!res.ok) {
        const detalle = data.errors
          ? Object.values(data.errors).flat().join(" ")
          : data.message;
        throw new Error(detalle || `Error ${res.status}`);
      }

      onVerificado?.(data.user);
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
      <h2>Verifica tu correo</h2>
      <p>
        Hemos enviado un código de 6 dígitos a <strong>{correo}</strong>.
      </p>

      {error && (
        <p className="login-error" role="alert">
          {error}
        </p>
      )}

      <label htmlFor="codigo">Código de verificación</label>
      <input
        id="codigo"
        type="text"
        inputMode="numeric"
        autoComplete="one-time-code"
        maxLength={6}
        required
        autoFocus
        value={codigo}
        onChange={(e) => setCodigo(e.target.value.replace(/\D/g, ""))}
      />

      <button type="submit" disabled={enviando || codigo.length !== 6}>
        {enviando ? "Verificando…" : "Verificar"}
      </button>

      <p>
        ¿Te has equivocado de correo?{" "}
        <button type="button" onClick={onVolver}>
          Volver al registro
        </button>
      </p>
    </form>
  );
}
