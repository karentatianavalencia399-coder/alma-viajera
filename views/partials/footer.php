<footer class="footer">
    <div class="footer-inner">
        <div>
            <div class="footer-logo"><img src="../../public/img/logo-yaku.png" alt="Yakü" style="height:40px;width:auto;display:block;"></div>
            <p style="font-size:12px;line-height:1.7;">Plataforma oficial de turismo de la Secretaría de Turismo de Girardot, Cundinamarca.</p>
            <div style="display:flex;gap:7px;margin-top:12px;">
                <div style="width:9px;height:9px;border-radius:50%;background:#e74c3c;"></div>
                <div style="width:9px;height:9px;border-radius:50%;background:#F5A623;"></div>
                <div style="width:9px;height:9px;border-radius:50%;background:#27AE60;"></div>
                <div style="width:9px;height:9px;border-radius:50%;background:#2980b9;"></div>
            </div>
        </div>
        <div>
            <div class="f-title">Explorar</div>
            <ul class="f-links">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="hoteles.php">Hoteles</a></li>
                <li><a href="sitios_turisticos.php">Sitios Turísticos</a></li>
                <li><a href="eventos.php">Eventos</a></li>
                <li><a href="transporte.php">Transporte</a></li>
            </ul>
        </div>
        <div>
            <div class="f-title">Contacto</div>
            <ul class="f-links">
                <li><a href="#"><i class="fas fa-map-marker-alt"></i> Girardot, Cundinamarca</a></li>
                <li><a href="tel:+5718310000"><i class="fas fa-phone"></i> +57 (1) 831 0000</a></li>
                <li><a href="mailto:turismo@girardot.gov.co"><i class="fas fa-envelope"></i> turismo@girardot.gov.co</a></li>
            </ul>
        </div>
        <div>
            <div class="f-title"><?php echo $es_usuario ? 'Mi cuenta' : 'Modo invitado'; ?></div>
            <?php if ($es_usuario): ?>
            <ul class="f-links">
                <li><a href="../perfil/index.php">Mi perfil</a></li>
                <li><a href="../perfil/logout.php">Cerrar sesión</a></li>
            </ul>
            <?php else: ?>
            <p style="font-size:12px;line-height:1.7;">Estás explorando como invitado. Crea una cuenta para guardar favoritos, dejar reseñas y acceder a descuentos.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© 2026 Yakü · Secretaría de Turismo de Girardot</span>
        <span>Plataforma oficial de turismo</span>
    </div>
</footer>
