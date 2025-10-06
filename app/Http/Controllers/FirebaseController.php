<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Kreait\Firebase\Factory;

class FirebaseController extends Controller
{
    private $database;

    public function __construct()
    {
        try {
            // Usar directamente la variable de entorno que está correctamente configurada
            $credentialsPath = base_path(env('FIREBASE_CREDENTIALS'));
            $databaseUrl = env('FIREBASE_DATABASE_URL');

            // Verificar que el archivo existe
            if (!file_exists($credentialsPath)) {
                throw new \Exception("Archivo de credenciales no encontrado: " . $credentialsPath);
            }

            $this->database = (new \Kreait\Firebase\Factory)
                ->withServiceAccount($credentialsPath)
                ->withDatabaseUri($databaseUrl)
                ->createDatabase();

        } catch (\Throwable $e) {
            dd('🔥 Error Firebase:', $e->getMessage());
        }
    }



    public function getData()
    {
        $data = $this->database->getReference('usuarios')->getValue();
        return response()->json($data ?? []);
    }

    public function addData(Request $request)
    {
        $postData = [
            'nombre' => $request->input('nombre'),
            'rol' => $request->input('rol'),
        ];

        $newUser = $this->database->getReference('usuarios')->push($postData);

        return response()->json([
            'message' => 'Usuario agregado correctamente',
            'data' => $newUser->getValue()
        ]);
    }

    public function updateData($id, Request $request)
    {
        $updateData = [
            'nombre' => $request->input('nombre'),
            'rol' => $request->input('rol'),
        ];

        $this->database->getReference('usuarios/' . $id)->update($updateData);

        return response()->json(['message' => 'Usuario actualizado correctamente']);
    }

    public function deleteData($id)
    {
        $this->database->getReference('usuarios/' . $id)->remove();
        return response()->json(['message' => 'Usuario eliminado correctamente']);
    }
}
