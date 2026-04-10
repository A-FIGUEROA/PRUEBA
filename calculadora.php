<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calculadora PHP</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #1a1a2e;
            font-family: 'Segoe UI', sans-serif;
        }

        .calculadora {
            background: #16213e;
            border-radius: 20px;
            padding: 24px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
            width: 320px;
        }

        .pantalla {
            background: #0f3460;
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 20px;
            text-align: right;
        }

        .pantalla .expresion {
            color: #a0a0c0;
            font-size: 14px;
            min-height: 20px;
            margin-bottom: 8px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .pantalla .resultado {
            color: #e94560;
            font-size: 36px;
            font-weight: 300;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .botones {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
        }

        button {
            padding: 18px;
            border: none;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        button:active {
            transform: scale(0.93);
        }

        .btn-numero {
            background: #1a1a3e;
            color: #ffffff;
        }

        .btn-numero:hover {
            background: #252550;
        }

        .btn-operador {
            background: #0f3460;
            color: #e94560;
        }

        .btn-operador:hover {
            background: #1a4a80;
        }

        .btn-igual {
            background: #e94560;
            color: #ffffff;
            grid-column: span 2;
        }

        .btn-igual:hover {
            background: #ff6080;
        }

        .btn-ac {
            background: #533483;
            color: #ffffff;
            grid-column: span 2;
        }

        .btn-ac:hover {
            background: #6a45a0;
        }

        .btn-borrar {
            background: #533483;
            color: #ffffff;
        }

        .btn-borrar:hover {
            background: #6a45a0;
        }

        .error {
            color: #ff9944;
            font-size: 20px;
        }
    </style>
</head>
<body>

<?php
$resultado = '0';
$expresion = '';
$error = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $expresion_actual = $_POST['expresion_actual'] ?? '';
    $display_actual = $_POST['display_actual'] ?? '0';

    switch ($accion) {
        case 'numero':
            $valor = $_POST['valor'] ?? '';
            if ($display_actual === '0' && $valor !== '.') {
                $expresion = $expresion_actual . $valor;
                $resultado = $valor;
            } elseif ($valor === '.' && strpos($display_actual, '.') !== false) {
                $expresion = $expresion_actual;
                $resultado = $display_actual;
            } else {
                $expresion = $expresion_actual . $valor;
                $resultado = $display_actual . $valor;
            }
            break;

        case 'operador':
            $operador = $_POST['valor'] ?? '';
            if ($expresion_actual !== '' && in_array(substr($expresion_actual, -1), ['+', '-', '*', '/'])) {
                $expresion = substr($expresion_actual, 0, -1) . $operador;
            } else {
                $expresion = $expresion_actual . $operador;
            }
            $resultado = '0';
            break;

        case 'calcular':
            $expr = $expresion_actual;
            if ($expr === '') {
                $resultado = $display_actual;
                $expresion = '';
                break;
            }
            // Eliminar operador al final si existe
            $expr = rtrim($expr, '+-*/');

            // --- Parser seguro: Shunting-Yard + evaluacion en pila ---
            function tokenizar(string $expr): array|false {
                $tokens = [];
                $i = 0;
                $len = strlen($expr);
                while ($i < $len) {
                    if ($expr[$i] === ' ') { $i++; continue; }
                    if (ctype_digit($expr[$i]) || $expr[$i] === '.') {
                        $num = '';
                        $puntos = 0;
                        while ($i < $len && (ctype_digit($expr[$i]) || $expr[$i] === '.')) {
                            if ($expr[$i] === '.') $puntos++;
                            if ($puntos > 1) return false;
                            $num .= $expr[$i++];
                        }
                        $tokens[] = ['tipo' => 'num', 'val' => (float)$num];
                    } elseif (in_array($expr[$i], ['+', '-', '*', '/'])) {
                        $tokens[] = ['tipo' => 'op', 'val' => $expr[$i++]];
                    } else {
                        return false; // caracter no permitido
                    }
                }
                return $tokens;
            }

            function calcular_expr(string $expr): float|string {
                $tokens = tokenizar($expr);
                if ($tokens === false || empty($tokens)) return 'Error';

                // Shunting-Yard: convierte a notacion postfija
                $precedencia = ['+' => 1, '-' => 1, '*' => 2, '/' => 2];
                $salida = [];
                $operadores = [];

                foreach ($tokens as $token) {
                    if ($token['tipo'] === 'num') {
                        $salida[] = $token['val'];
                    } elseif ($token['tipo'] === 'op') {
                        while (!empty($operadores) &&
                               isset($precedencia[end($operadores)]) &&
                               $precedencia[end($operadores)] >= $precedencia[$token['val']]) {
                            $salida[] = array_pop($operadores);
                        }
                        $operadores[] = $token['val'];
                    }
                }
                while (!empty($operadores)) {
                    $salida[] = array_pop($operadores);
                }

                // Evaluar notacion postfija
                $pila = [];
                foreach ($salida as $elem) {
                    if (is_float($elem)) {
                        $pila[] = $elem;
                    } else {
                        if (count($pila) < 2) return 'Error';
                        $b = array_pop($pila);
                        $a = array_pop($pila);
                        switch ($elem) {
                            case '+': $pila[] = $a + $b; break;
                            case '-': $pila[] = $a - $b; break;
                            case '*': $pila[] = $a * $b; break;
                            case '/':
                                if ($b == 0) return 'Error: div/0';
                                $pila[] = $a / $b;
                                break;
                        }
                    }
                }

                if (count($pila) !== 1) return 'Error';
                return $pila[0];
            }

            $calc_resultado = calcular_expr($expr);

            if (is_string($calc_resultado)) {
                $resultado = $calc_resultado;
                $error = true;
            } else {
                $resultado = (fmod($calc_resultado, 1) == 0 && !is_infinite($calc_resultado))
                    ? (string)(int)$calc_resultado
                    : rtrim(rtrim(number_format($calc_resultado, 10, '.', ''), '0'), '.');
            }
            $expresion = $error ? '' : $expresion_actual . '=';
            break;

        case 'borrar':
            if (strlen($expresion_actual) > 0) {
                $expresion = substr($expresion_actual, 0, -1);
                $nuevo_display = substr($display_actual, 0, -1);
                $resultado = $nuevo_display === '' ? '0' : $nuevo_display;
            } else {
                $expresion = '';
                $resultado = '0';
            }
            break;

        case 'limpiar':
            $expresion = '';
            $resultado = '0';
            break;

        default:
            $expresion = $expresion_actual;
            $resultado = $display_actual;
    }
}

$resultado_class = $error ? 'resultado error' : 'resultado';
?>

<div class="calculadora">
    <div class="pantalla">
        <div class="expresion"><?= htmlspecialchars($expresion) ?></div>
        <div class="<?= $resultado_class ?>"><?= htmlspecialchars($resultado) ?></div>
    </div>

    <form method="POST">
        <input type="hidden" name="expresion_actual" id="expresion_actual" value="<?= htmlspecialchars($expresion) ?>">
        <input type="hidden" name="display_actual" id="display_actual" value="<?= htmlspecialchars($resultado) ?>">
        <input type="hidden" name="accion" id="accion" value="">
        <input type="hidden" name="valor" id="valor" value="">

        <div class="botones">
            <!-- Fila 1 -->
            <button type="submit" class="btn-ac" onclick="setAccion('limpiar', '')">AC</button>
            <button type="submit" class="btn-borrar" onclick="setAccion('borrar', '')">&#9003;</button>
            <button type="submit" class="btn-operador" onclick="setAccion('operador', '/')">&divide;</button>

            <!-- Fila 2 -->
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '7')">7</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '8')">8</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '9')">9</button>
            <button type="submit" class="btn-operador" onclick="setAccion('operador', '*')">&times;</button>

            <!-- Fila 3 -->
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '4')">4</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '5')">5</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '6')">6</button>
            <button type="submit" class="btn-operador" onclick="setAccion('operador', '-')">&minus;</button>

            <!-- Fila 4 -->
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '1')">1</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '2')">2</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '3')">3</button>
            <button type="submit" class="btn-operador" onclick="setAccion('operador', '+')">+</button>

            <!-- Fila 5 -->
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '0')">0</button>
            <button type="submit" class="btn-numero" onclick="setAccion('numero', '.')">.</button>
            <button type="submit" class="btn-igual" onclick="setAccion('calcular', '')">=</button>
        </div>
    </form>
</div>

<script>
    function setAccion(accion, valor) {
        document.getElementById('accion').value = accion;
        document.getElementById('valor').value = valor;
    }
</script>

</body>
</html>
