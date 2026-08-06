-- Nuevos campos de configuración
INSERT IGNORE INTO `configuracion` (`clave`, `valor`, `tipo`, `grupo`) VALUES
('slogan',                   'Tu compañero perfecto para explorar Girardot', 'string',   'general'),
('sitio_web',                'https://almaviajera.girardot.gov.co',          'url',      'general'),
('direccion_fisica',         'Cll 15 # 10-25, Girardot',                     'string',   'general'),
('limite_usuarios',          '100',                                           'number',   'seguridad'),
('sesion_minutos',           '60',                                            'number',   'seguridad'),
('registro_abierto',         'true',                                          'boolean',  'seguridad'),
('mantenimiento',            'false',                                         'boolean',  'seguridad'),
('verificacion_email',       'true',                                          'boolean',  'seguridad'),
('email_alertas',            'soporte@almaviajera.com',                       'email',    'notificaciones'),
('frecuencia_reportes',      'Semanal',                                       'string',   'notificaciones'),
('alertas_nuevos_usuarios',  'true',                                          'boolean',  'notificaciones'),
('alertas_nuevas_resenas',   'true',                                          'boolean',  'notificaciones'),
('reportes_semanales',       'false',                                         'boolean',  'notificaciones');
