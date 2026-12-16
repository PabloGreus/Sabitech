<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\api\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        // 1. Comprobar que llegan los datos
        $request->validate([
            'correo'    => 'required|string',
            'contraseña' => 'required',
        ]);

        // 2. Buscar al usuario por su email
        $usuario = DB::table('usuarios')
            ->where('correo', $request->correo)
            ->first();

        // 3. Si no existe o la contraseña no coincide, error
        if (!$usuario || !Hash::check($request->contraseña, $usuario->contraseña)) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if (is_null($usuario->correo_verificado)) {
            return response()->json([
                'message' => 'Debes verificar tu correo antes de iniciar sesión.',
            ], 403);
        }
        // 4. Todo bien: devolver el usuario (sin la contraseña)
        return response()->json([
            'user' => [
                'id'     => $usuario->id_usuario,
                'nombre' => $usuario->nombre,
                'email'  => $usuario->correo,
            ],
        ], 200);
    }

     public function solicitarRegistro(Request $request): JsonResponse
    {
        $request->validate([
            'nombre'     => 'required|string|max:100',
            'correo'     => 'required|string|email|max:100|unique:usuarios,correo',
            'contraseña' => 'required|string|min:6',
        ]);

        $codigo = (string) random_int(100000, 999999);

        Cache::put($this->claveCache($request->correo), [
            'nombre'     => $request->nombre,
            'correo'     => $request->correo,
            'contraseña' => Hash::make($request->contraseña),
            'codigo'     => $codigo,
            'intentos'   => 0,
        ], now()->addMinutes(15));

        Mail::raw(
            "Tu código de verificación es: {$codigo}\n\nCaduca en 15 minutos.",
            fn ($mensaje) => $mensaje
                ->to($request->correo)
                ->subject('Verifica tu correo')
        );

        return response()->json([
            'message' => 'Te hemos enviado un código al correo.',
        ]);
    }

    // PASO 2: comprobar el código e insertar en la base de datos
    public function verificarRegistro(Request $request): JsonResponse
    {
        $request->validate([
            'correo' => 'required|email',
            'codigo' => 'required|digits:6',
        ]);

        $clave = $this->claveCache($request->correo);
        $pendiente = Cache::get($clave);

        if (!$pendiente) {
            return response()->json(['message' => 'El código ha caducado o no existe. Solicita uno nuevo.'], 422);
        }

        if ($pendiente['intentos'] >= 5) {
            Cache::forget($clave);
            return response()->json(['message' => 'Demasiados intentos. Solicita un nuevo código.'], 429);
        }

        if (!hash_equals($pendiente['codigo'], $request->codigo)) {
            $pendiente['intentos']++;
            Cache::put($clave, $pendiente, now()->addMinutes(15));
            return response()->json(['message' => 'Código incorrecto.'], 422);
        }

        if (DB::table('usuarios')->where('correo', $pendiente['correo'])->exists()) {
            Cache::forget($clave);
            return response()->json(['message' => 'El correo ya se encuentra registrado.'], 422);
        }

        $idUsuario = DB::table('usuarios')->insertGetId([
            'nombre'            => $pendiente['nombre'],
            'correo'            => $pendiente['correo'],
            'contraseña'        => $pendiente['contraseña'],
            'correo_verificado' => now(),
        ]);

        Cache::forget($clave);

        return response()->json([
            'message' => 'Usuario registrado con éxito.',
            'user' => [
                'id'     => $idUsuario,
                'nombre' => $pendiente['nombre'],
                'email'  => $pendiente['correo'],
            ],
        ], 201);
    }

    private function claveCache(string $correo): string
    {
        return 'registro_pendiente:' . strtolower($correo);
    }
}