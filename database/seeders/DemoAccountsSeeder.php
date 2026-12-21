<?php
// SAI Turismo — Cuentas de demostración local. No ejecutar en un servidor accesible al público; sus credenciales de ejemplo no son apropiadas para producción.
namespace Database\Seeders;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Cuentas de PRUEBA para capturas y demostración local. No usar en producción.
// php artisan db:seed --class=DemoAccountsSeeder
class DemoAccountsSeeder extends Seeder {
    public const ACCOUNTS = [
        ['turista.demo@sai.test', 'Turista Demo', 'turista', 'jQ0rK9sCFeTe'],
        ['prestador.demo@sai.test', 'Prestador Demo', 'prestador', 'frl7fnMZWnEs'],
    ];
    public function run(): void {
        foreach (self::ACCOUNTS as [$email, $name, $role, $password]) {
            $u = User::firstOrNew(['email' => $email]);
            $u->name = $name; $u->role = $role; $u->password = Hash::make($password);
            $u->save();
        }
    }
}
