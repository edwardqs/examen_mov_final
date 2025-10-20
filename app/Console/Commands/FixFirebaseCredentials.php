<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FirebaseService;
use App\Models\Product;

class FixFirebaseCredentials extends Command
{
    protected $signature = 'firebase:fix';
    protected $description = 'Intenta solucionar problemas de credenciales de Firebase';

    public function handle()
    {
        $this->info('🔧 Intentando solucionar problemas de Firebase...');
        
        // Limpiar cache de configuración
        $this->info('🧹 Limpiando cache de configuración...');
        $this->call('config:clear');
        $this->call('cache:clear');
        
        // Verificar permisos del archivo
        $credentialsPath = base_path('firebase/bionic-2329495-firebase-adminsdk-fbsvc-ddd75c8856.json');
        $this->info("📁 Verificando archivo: {$credentialsPath}");
        
        if (!file_exists($credentialsPath)) {
            $this->error('❌ El archivo de credenciales no existe');
            return 1;
        }
        
        // Verificar que el archivo sea legible
        if (!is_readable($credentialsPath)) {
            $this->error('❌ El archivo de credenciales no es legible');
            return 1;
        }
        
        // Verificar contenido JSON válido
        $content = file_get_contents($credentialsPath);
        $credentials = json_decode($content, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('❌ El archivo de credenciales no contiene JSON válido');
            return 1;
        }
        
        $this->info('✅ Archivo de credenciales válido');
        
        // Verificar campos requeridos
        $requiredFields = ['type', 'project_id', 'private_key_id', 'private_key', 'client_email', 'client_id'];
        foreach ($requiredFields as $field) {
            if (!isset($credentials[$field])) {
                $this->error("❌ Campo requerido faltante: {$field}");
                return 1;
            }
        }
        
        $this->info('✅ Todos los campos requeridos están presentes');
        
        // Verificar fecha de creación de la clave privada
        if (isset($credentials['private_key'])) {
            // Extraer información de la clave privada
            $privateKey = $credentials['private_key'];
            $this->info('🔑 Clave privada encontrada');
            
            // Verificar formato de la clave
            if (strpos($privateKey, '-----BEGIN PRIVATE KEY-----') === false) {
                $this->error('❌ Formato de clave privada inválido');
                return 1;
            }
        }
        
        // Verificar variables de entorno
        $this->info('🌐 Verificando variables de entorno...');
        $firebaseCredentials = env('FIREBASE_CREDENTIALS');
        $firebaseDbUrl = env('FIREBASE_DATABASE_URL');
        
        $this->info("FIREBASE_CREDENTIALS: {$firebaseCredentials}");
        $this->info("FIREBASE_DATABASE_URL: {$firebaseDbUrl}");
        
        // Intentar crear una nueva instancia del servicio Firebase
        $this->info('🔄 Probando nueva instancia de FirebaseService...');
        
        try {
            // Forzar recreación del servicio
            app()->forgetInstance(FirebaseService::class);
            $firebaseService = app(FirebaseService::class);
            
            $product = Product::first();
            if (!$product) {
                $this->error('❌ No hay productos para probar');
                return 1;
            }
            
            $this->info("🛍️ Probando sincronización con producto ID: {$product->id}");
            
            // Intentar sincronizar
            $result = $firebaseService->syncProduct($product);
            
            if ($result) {
                $this->info('✅ ¡Sincronización exitosa! El problema se ha solucionado.');
                return 0;
            } else {
                $this->error('❌ La sincronización sigue fallando');
                
                // Sugerencias adicionales
                $this->warn('💡 Sugerencias adicionales:');
                $this->warn('1. Verificar que la cuenta de servicio tenga permisos de "Firebase Realtime Database Admin"');
                $this->warn('2. Verificar que el proyecto Firebase esté activo');
                $this->warn('3. Regenerar completamente las credenciales desde la consola de Firebase');
                $this->warn('4. Verificar que la URL de la base de datos sea correcta');
                
                return 1;
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error: {$e->getMessage()}");
            $this->error("📍 Archivo: {$e->getFile()}:{$e->getLine()}");
            return 1;
        }
    }
}