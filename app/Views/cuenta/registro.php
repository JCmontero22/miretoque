<?php use App\Services\Suscripcion; ?>
<div class="wrap sec"><form class="narrow stackv" data-ajax action="<?= url('/registro') ?>"><h1>Registra tu salón</h1><p>Pruébalo gratis <?= Suscripcion::DIAS_PRUEBA ?> días, sin dar un medio de pago. Después podrás agregar tu equipo, servicios, precios y horarios.</p>
<input type="hidden" name="zona" id="zona">
<label class="f">Nombre del salón<input id="r-name" name="nombre" maxlength="60" required></label><label class="f">Ciudad o zona<input id="r-city" name="ciudad" maxlength="60" required></label><label class="f">Correo<input id="r-mail" name="correo" type="email" autocomplete="email" maxlength="120" required></label>
<label class="f">Contraseña<input id="r-pass" name="clave" type="password" autocomplete="new-password" minlength="8" maxlength="72" required><small>Mínimo 8 caracteres.</small></label>
<p class="err" role="alert"></p><button class="btn">Crear mi espacio</button><p>¿Ya tienes cuenta? <a href="<?= url('/entrar') ?>">Entra aquí</a></p></form></div>
