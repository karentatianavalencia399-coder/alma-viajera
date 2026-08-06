<?php
// Requiere en el ámbito: $es_usuario, $usuario_nombre, $nav_activo (nombre de archivo activo, ej. 'hoteles.php')
$nav_activo = $nav_activo ?? '';
?>
<nav class="nav">
    <a href="../../index.php" class="nav-logo"><img src="../../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></a>
    <div class="nav-links">
        <a href="index.php" class="<?php echo $nav_activo==='index.php'?'active':''; ?>"><i class="fas fa-home"></i> Inicio</a>
        <a href="hoteles.php" class="<?php echo $nav_activo==='hoteles.php'?'active':''; ?>"><i class="fas fa-hotel"></i> Hoteles</a>
        <a href="sitios_turisticos.php" class="<?php echo $nav_activo==='sitios_turisticos.php'?'active':''; ?>"><i class="fas fa-map-marker-alt"></i> Sitios Turísticos</a>
        <a href="eventos.php" class="<?php echo $nav_activo==='eventos.php'?'active':''; ?>"><i class="fas fa-calendar-alt"></i> Eventos</a>
        <a href="transporte.php" class="<?php echo $nav_activo==='transporte.php'?'active':''; ?>"><i class="fas fa-bus"></i> Transporte</a>
        <a href="emprendimientos.php" style="color:#F5A623;"><i class="fas fa-store"></i> Emprendimientos</a>
        <a href="emergencias.php" style="color:#e74c3c;"><i class="fas fa-ambulance"></i> Emergencias</a>
    </div>
    <div class="nav-right">
        <?php if ($es_usuario): ?>
            <span style="font-size:13px;color:rgba(255,255,255,0.6);"><i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($usuario_nombre); ?></span>
            <a href="../perfil/logout.php" class="nav-btn outline"><i class="fas fa-sign-out-alt"></i> Salir</a>
        <?php else: ?>
            <a href="../perfil/login.php" class="nav-btn outline">Iniciar sesión</a>
            <a href="../perfil/registro.php" class="nav-btn solid">Crear cuenta</a>
        <?php endif; ?>
    </div>
</nav>
