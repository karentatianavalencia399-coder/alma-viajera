<div class="guest-modal-overlay" id="guestModal" onclick="if(event.target===this)cerrarGuestModal()">
    <div class="guest-modal">
        <div class="guest-modal-top">
            <button class="guest-btn-close" onclick="cerrarGuestModal()"><i class="fas fa-times"></i></button>
            <div class="guest-modal-icon">🔒</div>
            <div class="guest-modal-title">Función exclusiva para usuarios</div>
            <div class="guest-modal-sub">Crea una cuenta gratis para acceder a todos los detalles y funciones de la plataforma.</div>
        </div>
        <div class="guest-modal-body">
            <div class="guest-perks">
                <div class="guest-perk"><div class="guest-perk-icon" style="background:#e8f5ee;"><i class="fas fa-eye" style="color:#27AE60;"></i></div>Ver detalles completos de cada lugar</div>
                <div class="guest-perk"><div class="guest-perk-icon" style="background:#e3f0fd;"><i class="fas fa-star" style="color:#2980b9;"></i></div>Leer y escribir reseñas</div>
                <div class="guest-perk"><div class="guest-perk-icon" style="background:#fef0f0;"><i class="fas fa-heart" style="color:#e74c3c;"></i></div>Guardar tus favoritos</div>
                <div class="guest-perk"><div class="guest-perk-icon" style="background:#fef9e0;"><i class="fas fa-bell" style="color:#F5A623;"></i></div>Recibir notificaciones personalizadas</div>
            </div>
            <div class="guest-modal-btns">
                <a href="../perfil/registro.php" class="guest-btn-p"><i class="fas fa-user-plus"></i> Crear cuenta gratis</a>
                <a href="../perfil/login.php" class="guest-btn-s"><i class="fas fa-sign-in-alt"></i> Ya tengo cuenta — Iniciar sesión</a>
            </div>
        </div>
    </div>
</div>
<script>
function mostrarGuestModal(){
    document.getElementById('guestModal').classList.add('open');
    document.body.style.overflow='hidden';
    return true;
}
function cerrarGuestModal(){
    document.getElementById('guestModal').classList.remove('open');
    document.body.style.overflow='';
}
</script>
