<dl class="lista"><?php foreach ($servicios as $s): ?><div><dt><?= e($s['nombre']) ?><br><small><?= duracion($s['duracion']) ?></small></dt><dd><?= precio($s) ?></dd></div><?php endforeach ?>
<?php if (count($servicios) > 1): ?><div class="total"><dt>Total, <?= duracion($cita['duracion']) ?></dt><dd><?= precio($cita) ?></dd></div><?php endif ?></dl>
<?php if ($cita['precio_desde']): ?><p class="mute">El valor final depende del largo, el diseño o el producto. Te lo confirman en el salón.</p><?php endif ?>
