<?php
// SAI Turismo — Comando interactivo local para crear un administrador con contraseña ingresada de forma oculta.
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Pide email, nombre y contraseña, comprueba que la cuenta sea nueva y guarda su hash.
Artisan::command('turismo:admin', function () {
    $email=$this->ask('Correo del administrador');
    if(!filter_var($email,FILTER_VALIDATE_EMAIL)){$this->error('Correo inválido');return 1;}
    if(DB::table('users')->where('email',$email)->exists()){$this->error('Ya existe una cuenta con ese correo. Elija un correo nuevo.');return 1;}
    $name=$this->ask('Nombre','Administrador');
    $password=$this->secret('Contraseña nueva (mínimo 12 caracteres)');
    if(strlen((string)$password)<12||strlen($password)>128){$this->error('Contraseña inválida');return 1;}
    DB::table('users')->insert(['name'=>$name,'email'=>$email,'password'=>Hash::make($password),'role'=>'admin','created_at'=>now(),'updated_at'=>now()]);
    $this->info('Administrador creado.');return 0;
})->purpose('Crear una cuenta administrativa local');
