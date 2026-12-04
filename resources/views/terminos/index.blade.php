@extends('layouts.auth_layout')

@section('titulo', 'Términos y condiciones de uso | HealthWare')

@push('estilos')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <link rel="stylesheet" href="{{ asset('css/terminos.css') }}">
@endpush

@section('contenido')
    <article class="terminos">

        <header class="terminos-cabecera">
            <div class="terminos-sello">
                <span class="material-symbols-outlined">gavel</span>
            </div>
            <div>
                <h1>Términos y condiciones de uso del sistema</h1>
                <p>HealthWare · Sistema de Gestión Clínica · Versión {{ $version }} · Vigente desde {{ $vigenteDesde }}</p>
            </div>
        </header>

        <p class="terminos-resumen">
            Este documento regula el uso de HealthWare, el sistema de gestión clínica de la institución.
            Todas las personas con una cuenta (administradores, médicos, recepcionistas y contadores) deben
            conocerlo y cumplirlo. Al activar su cuenta usted declara que lo leyó completo y que lo acepta.
        </p>

        <nav class="terminos-indice" aria-label="Contenido">
            <strong>Contenido</strong>
            <ol>
                <li><a href="#alcance">Objeto y alcance</a></li>
                <li><a href="#cuenta">Cuenta y credenciales</a></li>
                <li><a href="#uso">Uso permitido</a></li>
                <li><a href="#confidencialidad">Confidencialidad y protección de datos</a></li>
                <li><a href="#prohibiciones">Lo que jamás debe hacerse</a></li>
                <li><a href="#bitacora">Bitácora y supervisión</a></li>
                <li><a href="#soporte">Disponibilidad, errores e incidentes</a></li>
                <li><a href="#sanciones">Penalizaciones</a></li>
                <li><a href="#cambios">Cambios en estos términos</a></li>
                <li><a href="#aceptacion">Aceptación</a></li>
            </ol>
        </nav>

        <section id="alcance" class="terminos-seccion">
            <h2><span>1</span> Objeto y alcance</h2>
            <ul>
                <li>Estos términos se aplican a toda persona que use el sistema, sin importar su rol, su cargo ni su
                    modalidad de contratación: personal permanente o temporal, practicantes y terceros autorizados.</li>
                <li>Rigen cualquier acceso, ya sea desde las instalaciones de la institución, desde un equipo propio o a distancia.</li>
                <li>HealthWare es una herramienta de trabajo para fines clínicos y administrativos de la institución.
                    No es un recurso personal ni puede usarse para otros fines.</li>
            </ul>
        </section>

        <section id="cuenta" class="terminos-seccion">
            <h2><span>2</span> Cuenta y credenciales</h2>
            <ul>
                <li>La cuenta es <strong>personal e intransferible</strong>. Todo lo que se haga con ella se atribuye a su titular.</li>
                <li>Las cuentas nuevas se activan verificando el correo con el enlace que llega por mensaje (vence en 48 horas).
                    La contraseña temporal que acompaña ese mensaje es de un solo uso: debe cambiarla en su primer ingreso, y lo
                    mismo ocurre cuando un administrador restablece su contraseña.</li>
                <li>Su contraseña debe tener al menos 8 caracteres, con mayúsculas, minúsculas y números. No la reutilice en otros
                    servicios ni la anote en lugares visibles.</li>
                <li>Cierre la sesión cada vez que se ausente y no deje sesiones abiertas en equipos compartidos.</li>
                <li>Si sospecha que otra persona conoce su contraseña, cámbiela de inmediato y avise al administrador del sistema.</li>
                <li>Tras varios intentos fallidos de acceso la cuenta puede bloquearse de forma temporal; el sistema avisa por correo.</li>
            </ul>
        </section>

        <section id="uso" class="terminos-seccion">
            <h2><span>3</span> Uso permitido</h2>
            <ul>
                <li>Use el sistema solo para las funciones propias de su rol y de su puesto. Cada rol ve y hace únicamente lo que
                    la institución le autorizó.</li>
                <li>Aplique siempre el criterio del <strong>mínimo necesario</strong>: consulte solo la información indispensable
                    para la atención o la gestión que está realizando.</li>
                <li>La información que registre debe ser veraz, completa y oportuna: expedientes, diagnósticos, órdenes, recetas,
                    facturas y pagos.</li>
                <li>El acceso excepcional a un expediente sin relación asistencial solo procede en una emergencia o con una
                    justificación escrita. Queda registrado y se revisa.</li>
            </ul>
        </section>

        <section id="confidencialidad" class="terminos-seccion">
            <h2><span>4</span> Confidencialidad y protección de datos</h2>
            <ul>
                <li>Los datos de los pacientes (identidad, diagnósticos, tratamientos y facturación) son confidenciales. El deber
                    de secreto continúa aunque termine su relación con la institución.</li>
                <li>No divulgue datos de pacientes ni del personal por ningún medio: mensajería, redes sociales, correo personal
                    o conversaciones fuera del ámbito asistencial.</li>
                <li>Los documentos impresos, las exportaciones (CSV o PDF) y las capturas de pantalla solo pueden usarse para el
                    fin autorizado. Custódielos y destrúyalos cuando ya no los necesite.</li>
                <li>Los correos del sistema llevan los datos mínimos. No envíe información clínica por canales no oficiales.</li>
            </ul>
        </section>

        <section id="prohibiciones" class="terminos-seccion terminos-seccion-alerta">
            <h2><span>5</span> Lo que jamás debe hacerse</h2>
            <p>Estas conductas están prohibidas en todo momento y sin excepción, aunque exista una instrucción verbal o la
                intención sea buena:</p>
            <ol>
                <li>Compartir, prestar o entregar su usuario y contraseña, o usar los de otra persona, aunque ella lo autorice.</li>
                <li>Consultar expedientes de familiares, conocidos, compañeros o personas públicas sin relación asistencial ni
                    necesidad laboral, aunque sea por simple curiosidad.</li>
                <li>Modificar, borrar u ocultar registros clínicos, financieros o de bitácora para encubrir una acción, o falsificar
                    información de diagnósticos, recetas, órdenes, facturas o pagos.</li>
                <li>Cobrar, anular, alterar o condonar facturas y pagos sin respaldo, o desviar fondos.</li>
                <li>Copiar, extraer, imprimir o fotografiar datos de pacientes de forma masiva, o para fines personales, comerciales
                    o de terceros.</li>
                <li>Divulgar datos de pacientes o del personal fuera del ámbito autorizado.</li>
                <li>Intentar eludir, desactivar o poner a prueba los controles de seguridad (roles, permisos, bitácora, verificación
                    de correo, bloqueos), explotar fallos, inyectar código o acceder a áreas de otros roles.</li>
                <li>Instalar o conectar software o dispositivos no autorizados, o usar el sistema para enviar correo no deseado o
                    contenido ofensivo o ilegal.</li>
                <li>Suplantar la identidad de otra persona, o crear cuentas, accesos o roles sin autorización.</li>
                <li>Prescribir, ordenar o despachar medicamentos y servicios sin sustento clínico o fuera de sus atribuciones.</li>
                <li>Ocultar o dejar de reportar un incidente de seguridad, un error grave o un acceso indebido del que tenga conocimiento.</li>
                <li>Usar datos reales de pacientes para pruebas, capacitaciones o demostraciones.</li>
                <li>Adjuntar en tickets, anuncios u otros módulos archivos con virus o con contenido ajeno al trabajo.</li>
            </ol>
        </section>

        <section id="bitacora" class="terminos-seccion">
            <h2><span>6</span> Bitácora y supervisión</h2>
            <ul>
                <li>El sistema registra qué hace cada cuenta, cuándo y sobre qué: accesos, cambios en expedientes, facturas, pagos,
                    cuentas y permisos, accesos excepcionales y exportaciones. Los usuarios no pueden modificar esos registros.</li>
                <li>La institución puede auditar el uso del sistema en cualquier momento. No existe expectativa de privacidad sobre
                    la actividad realizada en HealthWare.</li>
                <li>Los registros pueden usarse como evidencia en procesos disciplinarios, administrativos, civiles o penales.</li>
            </ul>
        </section>

        <section id="soporte" class="terminos-seccion">
            <h2><span>7</span> Disponibilidad, errores e incidentes</h2>
            <ul>
                <li>La institución procura que el sistema esté disponible, pero puede haber interrupciones por mantenimiento o fallas.
                    En ese caso siga los procedimientos de contingencia de la institución y registre después la información pendiente.</li>
                <li>Reporte sin demora los errores, los incidentes y cualquier sospecha de acceso indebido, mediante el módulo de
                    Soporte o directamente al administrador del sistema.</li>
            </ul>
        </section>

        <section id="sanciones" class="terminos-seccion">
            <h2><span>8</span> Penalizaciones</h2>
            <p>Las sanciones se aplican según la gravedad de la falta, la intención, la reincidencia y el daño causado, sin
                perjuicio de las acciones legales que correspondan.</p>

            <div class="terminos-tabla">
                <table>
                    <thead>
                        <tr>
                            <th>Gravedad</th>
                            <th>Ejemplos</th>
                            <th>Consecuencias</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="terminos-nivel terminos-nivel-leve">Leve</span></td>
                            <td>Dejar la sesión abierta, usar una contraseña débil o anotada, demorar el reporte de un error menor,
                                registrar datos incompletos sin mala intención.</td>
                            <td>Llamada de atención verbal o escrita y capacitación obligatoria.</td>
                        </tr>
                        <tr>
                            <td><span class="terminos-nivel terminos-nivel-grave">Grave</span></td>
                            <td>Consultar expedientes sin necesidad laboral, usar la sesión de otra persona, exportar o imprimir datos
                                sin autorización, registros inexactos reiterados, eludir controles sin causar daño.</td>
                            <td>Suspensión temporal de la cuenta, amonestación escrita, revisión de permisos y las sanciones
                                disciplinarias que establezca el reglamento interno.</td>
                        </tr>
                        <tr>
                            <td><span class="terminos-nivel terminos-nivel-muy-grave">Muy grave</span></td>
                            <td>Compartir credenciales, divulgar datos de pacientes, falsificar o destruir registros, fraude en
                                facturación o pagos, sabotaje o intentos de intrusión, extracción masiva de datos.</td>
                            <td>Desactivación o eliminación definitiva de la cuenta, terminación de la relación laboral o contractual
                                conforme a la ley, denuncia ante las autoridades competentes y reclamación de daños y perjuicios.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <ul>
                <li>La cuenta puede desactivarse de inmediato y de forma preventiva mientras se investiga una falta.</li>
                <li>El titular responde personalmente por todo lo realizado con su cuenta.</li>
                <li>Las responsabilidades civiles y penales se rigen por la legislación salvadoreña vigente.</li>
                <li>La obligación de confidencialidad subsiste aunque la cuenta se desactive o termine la relación con la institución.</li>
            </ul>
        </section>

        <section id="cambios" class="terminos-seccion">
            <h2><span>9</span> Cambios en estos términos</h2>
            <p>La institución puede actualizar estos términos. La versión vigente es la que se publica en esta dirección y se identifica
                por su número y su fecha. Cuando el cambio sea importante, podrá pedirse una nueva aceptación.</p>
        </section>

        <section id="aceptacion" class="terminos-seccion">
            <h2><span>10</span> Aceptación</h2>
            <p>Al marcar la casilla «Acepto los términos de uso del sistema» al activar su cuenta, usted confirma que leyó estos
                términos, que los comprendió y que se obliga a cumplirlos. El sistema registra esa aceptación en la bitácora con la
                fecha, la hora y la versión. Si tiene dudas, consulte al administrador del sistema antes de aceptar.</p>
        </section>

        <footer class="terminos-pie">
            <a href="{{ route('login') }}" class="btn btn-tonal">
                <span class="material-symbols-outlined">login</span>
                Ir al inicio de sesión
            </a>
            <button type="button" class="btn btn-icon" onclick="window.print()" title="Imprimir" aria-label="Imprimir">
                <span class="material-symbols-outlined">print</span>
            </button>
        </footer>

    </article>
@endsection
