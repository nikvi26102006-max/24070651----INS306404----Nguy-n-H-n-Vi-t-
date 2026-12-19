<?php
/**
 * Name: Nguyen Han Viet
 * Student ID: 24070651
 * Assignment: Homework 09 - Robust PHP Calculator
 * Date: 2026-12-06
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');

session_start();

/**
 * Thrown when calculator input is empty or non-numeric.
 */
class InvalidInputException extends Exception
{
}

/**
 * Thrown when an unsupported arithmetic operator is supplied.
 */
class InvalidOperatorException extends Exception
{
}

/**
 * Thrown when division or modulo by zero is attempted.
 */
class DivisionByZeroException extends Exception
{
}

/**
 * Safely escape output for HTML rendering.
 */
function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Retrieve the client IP address safely for logging.
 */
function getClientIp(): string
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'UNKNOWN';
    $ip = trim(str_replace(["\r", "\n"], '', $ip));
    return $ip !== '' ? $ip : 'UNKNOWN';
}

/**
 * Log caught exceptions to calculator_errors.log in the required format:
 * [YYYY-MM-DD HH:MM:SS] ExceptionType: message | Input: "a op b" | IP: user_ip
 */
function logCalculatorError(Exception $exception, string $rawInput): void
{
    $logFile        = __DIR__ . '/calculator_errors.log';
    $timestamp      = date('Y-m-d H:i:s');
    $exceptionType  = get_class($exception);
    $message        = trim(str_replace(["\r", "\n"], ' ', $exception->getMessage()));
    $sanitizedInput = str_replace(["\r", "\n", '"'], [' ', ' ', "'"], $rawInput);
    $clientIp       = getClientIp();

    $logEntry = sprintf(
        "[%s] %s: %s | Input: \"%s\" | IP: %s%s",
        $timestamp,
        $exceptionType,
        $message,
        $sanitizedInput,
        $clientIp,
        PHP_EOL
    );

    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Validate inputs, execute the arithmetic operation, and detect overflow/NaN.
 *
 * @throws InvalidInputException
 * @throws InvalidOperatorException
 * @throws DivisionByZeroException
 * @throws OverflowException
 */
function calculate(string $rawNum1, string $operator, string $rawNum2): float
{
    $allowedOperators = ['+', '-', '*', '/', '%', '**'];

    if ($rawNum1 === '' || $rawNum2 === '') {
        throw new InvalidInputException('Both numbers are required. Please enter values in both input fields.');
    }

    if (!is_numeric($rawNum1) || !is_numeric($rawNum2)) {
        throw new InvalidInputException('Invalid input detected. Please enter valid numeric values only.');
    }

    if (!in_array($operator, $allowedOperators, true)) {
        throw new InvalidOperatorException('Unsupported operator selected. Allowed operators are +, -, *, /, %, and **.');
    }

    $num1 = (float) $rawNum1;
    $num2 = (float) $rawNum2;

    if (is_infinite($num1) || is_nan($num1) || is_infinite($num2) || is_nan($num2)) {
        throw new OverflowException('Input value exceeds the representable numeric range.');
    }

    switch ($operator) {
        case '+':
            $result = $num1 + $num2;
            break;
        case '-':
            $result = $num1 - $num2;
            break;
        case '*':
            $result = $num1 * $num2;
            break;
        case '/':
            if ($num2 == 0.0) {
                throw new DivisionByZeroException('Division by zero is not allowed.');
            }
            $result = $num1 / $num2;
            break;
        case '%':
            if ($num2 == 0.0) {
                throw new DivisionByZeroException('Modulo by zero is not allowed.');
            }
            $result = fmod($num1, $num2);
            break;
        case '**':
            $result = $num1 ** $num2;
            break;
        default:
            throw new InvalidOperatorException('Unsupported operator selected.');
    }

    if (is_infinite($result) || is_nan($result)) {
        throw new OverflowException('Calculation resulted in a numeric overflow or undefined value.');
    }

    return (float) $result;
}

/**
 * Format division to 4 decimal places; display integers cleanly for other operations.
 */
function formatResult(float $result, string $operator): string
{
    if ($result == 0.0) {
        $result = 0.0;
    }

    if ($operator === '/') {
        return number_format($result, 4, '.', '');
    }

    if (fmod($result, 1.0) == 0.0) {
        if (abs($result) < 1e15) {
            return number_format($result, 0, '.', '');
        }
        return (string) $result;
    }

    if (abs($result) >= 1e15 || abs($result) < 1e-6) {
        return (string) $result;
    }

    return rtrim(rtrim(sprintf('%.10F', $result), '0'), '.');
}

// Initialize session history storage
if (!isset($_SESSION['history']) || !is_array($_SESSION['history'])) {
    $_SESSION['history'] = [];
}

$operators = [
    '+'  => '+ (Addition)',
    '-'  => '- (Subtraction)',
    '*'  => '* (Multiplication)',
    '/'  => '/ (Division)',
    '%'  => '% (Modulo)',
    '**' => '** (Exponentiation)',
];

// Sticky form defaults
$num1Input     = '';
$operatorInput = '+';
$num2Input     = '';

// Alert banner state
$alertType    = '';
$alertTitle   = '';
$alertMessage = '';

if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? (string) $_POST['action'] : 'calculate';

    if ($action === 'clear_history') {
        if (empty($_SESSION['history'])) {
            $alertType    = 'warning';
            $alertTitle   = 'History Already Empty';
            $alertMessage = 'There are no calculations in your current session to clear.';
        } else {
            $_SESSION['history'] = [];
            $alertType           = 'success';
            $alertTitle          = 'History Cleared';
            $alertMessage        = 'All calculation history for this session has been cleared.';
        }
    } else {
        $num1Input     = isset($_POST['num1']) ? trim((string) $_POST['num1']) : '';
        $operatorInput = isset($_POST['operator']) ? trim((string) $_POST['operator']) : '';
        $num2Input     = isset($_POST['num2']) ? trim((string) $_POST['num2']) : '';

        $rawInputLog = $num1Input . ' ' . $operatorInput . ' ' . $num2Input;

        try {
            $calculatedValue = calculate($num1Input, $operatorInput, $num2Input);
            $formattedResult = formatResult($calculatedValue, $operatorInput);
            $expression      = $num1Input . ' ' . $operatorInput . ' ' . $num2Input;
            $fullDisplay     = $expression . ' = ' . $formattedResult;

            array_unshift($_SESSION['history'], [
                'expression' => $expression,
                'result'     => $formattedResult,
                'timestamp'  => date('Y-m-d H:i:s'),
            ]);

            $alertType    = 'success';
            $alertTitle   = 'Calculation Result';
            $alertMessage = $fullDisplay;
        } catch (InvalidInputException $e) {
            logCalculatorError($e, $rawInputLog);
            $alertType    = 'warning';
            $alertTitle   = 'Input Warning';
            $alertMessage = $e->getMessage();
        } catch (InvalidOperatorException $e) {
            logCalculatorError($e, $rawInputLog);
            $alertType    = 'error';
            $alertTitle   = 'Operator Error';
            $alertMessage = $e->getMessage();
        } catch (DivisionByZeroException $e) {
            logCalculatorError($e, $rawInputLog);
            $alertType    = 'error';
            $alertTitle   = 'Division By Zero Error';
            $alertMessage = $e->getMessage();
        } catch (OverflowException $e) {
            logCalculatorError($e, $rawInputLog);
            $alertType    = 'error';
            $alertTitle   = 'Overflow Error';
            $alertMessage = $e->getMessage();
        } catch (Exception $e) {
            logCalculatorError($e, $rawInputLog);
            $alertType    = 'error';
            $alertTitle   = 'Unexpected Error';
            $alertMessage = 'An unexpected error occurred while processing your calculation. Please try again.';
        }
    }
}

$formAction = escapeHtml(isset($_SERVER['PHP_SELF']) ? (string) $_SERVER['PHP_SELF'] : 'calculator.php');
$history    = $_SESSION['history'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Robust PHP Calculator - Homework 09</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 32px 16px;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
            color: #1e293b;
            min-height: 100vh;
            line-height: 1.5;
        }

        .container {
            max-width: 780px;
            margin: 0 auto;
        }

        .card {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
            border: 1px solid #e2e8f0;
            padding: 28px;
            margin-bottom: 24px;
        }

        .header {
            margin-bottom: 24px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 16px;
        }

        .header h1 {
            margin: 0 0 6px;
            font-size: 1.65rem;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .header p {
            margin: 0;
            font-size: 0.95rem;
            color: #64748b;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            border: 1px solid transparent;
            border-left-width: 5px;
        }

        .alert-title {
            display: block;
            font-weight: 700;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            margin-bottom: 4px;
        }

        .alert-message {
            margin: 0;
            font-size: 1.05rem;
            word-break: break-word;
        }

        .alert-success {
            background-color: #ecfdf5;
            border-color: #a7f3d0;
            border-left-color: #10b981;
            color: #065f46;
        }

        .alert-success .alert-message {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 1.15rem;
            font-weight: 600;
        }

        .alert-error {
            background-color: #fef2f2;
            border-color: #fecaca;
            border-left-color: #ef4444;
            color: #991b1b;
        }

        .alert-warning {
            background-color: #fffbeb;
            border-color: #fde68a;
            border-left-color: #f59e0b;
            color: #92400e;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 210px 1fr;
            gap: 16px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 6px;
        }

        .form-group input[type="text"],
        .form-group select {
            width: 100%;
            padding: 11px 13px;
            font-size: 1rem;
            color: #0f172a;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
        }

        .form-group input[type="text"]:focus,
        .form-group select:focus {
            outline: none;
            background-color: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .button-row {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 22px;
            font-size: 0.95rem;
            font-weight: 600;
            border-radius: 8px;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color 0.15s ease, transform 0.05s ease, box-shadow 0.15s ease;
        }

        .btn:active {
            transform: translateY(1px);
        }

        .btn-primary {
            background-color: #2563eb;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.25);
        }

        .btn-primary:hover {
            background-color: #1d4ed8;
        }

        .btn-secondary {
            background-color: #ffffff;
            color: #b91c1c;
            border-color: #fca5a5;
        }

        .btn-secondary:hover {
            background-color: #fef2f2;
            border-color: #ef4444;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .section-header h2 {
            margin: 0;
            font-size: 1.2rem;
            color: #0f172a;
        }

        .badge {
            display: inline-block;
            padding: 3px 10px;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 999px;
            background-color: #e2e8f0;
            color: #334155;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.93rem;
        }

        thead th {
            text-align: left;
            padding: 11px 14px;
            background-color: #f8fafc;
            color: #475569;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            border-bottom: 2px solid #e2e8f0;
        }

        tbody td {
            padding: 11px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        tbody tr:hover {
            background-color: #eff6ff;
        }

        .mono {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        }

        .result-cell {
            font-weight: 700;
            color: #047857;
        }

        .timestamp-cell {
            color: #64748b;
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 28px 16px;
            color: #64748b;
            background-color: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            font-size: 0.95rem;
        }

        .footer {
            text-align: center;
            font-size: 0.85rem;
            color: #64748b;
            margin-top: 8px;
        }

        @media (max-width: 640px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="header">
                <h1>Robust PHP Calculator</h1>
                <p>Perform arithmetic calculations with custom exception handling, error logging, and session history.</p>
            </div>

            <?php if ($alertType !== ''): ?>
                <div class="alert alert-<?php echo escapeHtml($alertType); ?>" role="alert">
                    <span class="alert-title"><?php echo escapeHtml($alertTitle); ?></span>
                    <p class="alert-message"><?php echo escapeHtml($alertMessage); ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo $formAction; ?>" novalidate>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="num1">First Number</label>
                        <input
                            type="text"
                            id="num1"
                            name="num1"
                            value="<?php echo escapeHtml($num1Input); ?>"
                            placeholder="e.g., 10"
                            autocomplete="off"
                        >
                    </div>

                    <div class="form-group">
                        <label for="operator">Operator</label>
                        <select id="operator" name="operator">
                            <?php foreach ($operators as $opValue => $opLabel): ?>
                                <option
                                    value="<?php echo escapeHtml($opValue); ?>"
                                    <?php echo ($operatorInput === $opValue) ? 'selected' : ''; ?>
                                >
                                    <?php echo escapeHtml($opLabel); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="num2">Second Number</label>
                        <input
                            type="text"
                            id="num2"
                            name="num2"
                            value="<?php echo escapeHtml($num2Input); ?>"
                            placeholder="e.g., 3"
                            autocomplete="off"
                        >
                    </div>
                </div>

                <div class="button-row">
                    <button type="submit" name="action" value="calculate" class="btn btn-primary">
                        Calculate
                    </button>
                    <button type="submit" name="action" value="clear_history" class="btn btn-secondary">
                        Clear History
                    </button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="section-header">
                <h2>Calculation History</h2>
                <span class="badge">
                    <?php echo count($history); ?> <?php echo count($history) === 1 ? 'entry' : 'entries'; ?>
                </span>
            </div>

            <?php if (empty($history)): ?>
                <div class="empty-state">
                    No calculations recorded in this session yet. Enter two numbers above and click <strong>Calculate</strong>.
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Expression</th>
                                <th>Result</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($history as $index => $entry): ?>
                                <tr>
                                    <td><?php echo (int) ($index + 1); ?></td>
                                    <td class="mono"><?php echo escapeHtml((string) ($entry['expression'] ?? '')); ?></td>
                                    <td class="mono result-cell"><?php echo escapeHtml((string) ($entry['result'] ?? '')); ?></td>
                                    <td class="timestamp-cell"><?php echo escapeHtml((string) ($entry['timestamp'] ?? '')); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="footer">
            Homework 09 &mdash; Robust PHP Calculator &bull; Nguyen Han Viet (24070651)
        </div>
    </div>
</body>
</html>
