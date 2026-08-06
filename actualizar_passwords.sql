-- Ejecuta este SQL en phpMyAdmin para encriptar las contraseñas existentes

UPDATE usuarios SET password = '$2y$10$Krmw52J.xcN56x/MvKjsj.c43KKWLWNgmURzc4aTcan8xER46dKyG' WHERE id = 1;
UPDATE usuarios SET password = '$2y$10$Apm8s4Z0.6HVJZFzXhqqIO8IzL.4lBVDT49nXMPyeoHcnqC7EQxJS' WHERE id = 5;
UPDATE usuarios SET password = '$2y$10$gnmNKOYMZnPAaB83iW0DxudQkZlyr5bZ4s85V91AaG64ZI2p93Qw2' WHERE id = 10;
