<?php

/**
 * Cipher
 *
 * Clase encargada del cifrado y descifrado de información sensible.
 * Proporciona métodos para proteger datos mediante algoritmos de cifrado simétrico,
 * hashing de contraseñas, tokens seguros para URL y conversiones de base.
 *
 * @author Pirulug
 * @link   https://github.com/pirulug
 */
class Cipher {
  // --------------------------------------------------------------------------
  // PROPIEDADES DE CONFIGURACIÓN
  // --------------------------------------------------------------------------

  private $method;
  private $secretKey;
  private $secretIv;

  private $alphabets = [
    'lowercase' => 'abcdefghijklmnopqrstuvwxyz',
    'uppercase' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
    'numbers'   => '0123456789',
    'mixed'     => 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'
  ];

  /**
   * Constructor que inicializa el cifrador con valores predeterminados o personalizados.
   *
   * @param string|null $key Llave secreta opcional.
   * @param string|null $iv Vector de inicialización opcional.
   * @param string $method Método OpenSSL (por defecto aes-256-cbc).
   */
  public function __construct($key = null, $iv = null, $method = 'aes-256-cbc') {
    $default_key = defined('APP_KEY') ? APP_KEY : (defined('APP_NAME') ? APP_NAME . '_piru_secret_key' : 'piruadmin_secret_key');
    $this->method = strtolower($method);
    $this->secretKey = hash('sha256', $key ?? $default_key, true);
    $this->secretIv = substr(hash('sha256', $iv ?? ($default_key . '_iv')), 0, 16);
  }

  // --------------------------------------------------------------------------
  // SECCIÓN: CONFIGURACIÓN (FLUENT API)
  // --------------------------------------------------------------------------

  /**
   * Define el método de cifrado (ej: aes-256-cbc).
   *
   * @param string $method Algoritmo soportado por OpenSSL.
   * @return self Instancia actual.
   */
  public function method($method) {
    $method = strtolower($method);

    if (!in_array($method, openssl_get_cipher_methods(), true)) {
      throw new InvalidArgumentException('Método de cifrado no soportado: ' . $method);
    }

    $this->method = $method;
    return $this;
  }

  /**
   * Define la llave secreta para el cifrado.
   *
   * @param string $key Llave cruda.
   * @return self Instancia actual.
   */
  public function secretkey($key) {
    $this->secretKey = hash('sha256', $key, true);
    return $this;
  }

  /**
   * Define el vector de inicialización (IV).
   *
   * @param string $iv Vector de 16 bytes.
   * @return self Instancia actual.
   */
  public function secretiv($iv) {
    if (strlen($iv) !== 16) {
      throw new InvalidArgumentException('El IV debe tener 16 bytes.');
    }

    $this->secretIv = $iv;
    return $this;
  }

  /**
   * Valida que el cifrador tenga todos los parámetros necesarios.
   */
  private function validateCipher() {
    if (!$this->method || !$this->secretKey || !$this->secretIv) {
      throw new RuntimeException('Cipher no configurado correctamente.');
    }
  }

  // --------------------------------------------------------------------------
  // SECCIÓN: CIFRADO Y DESCIFRADO
  // --------------------------------------------------------------------------

  /**
   * Cifra un texto plano y lo devuelve en formato Base64.
   *
   * @param string $plainText Texto original.
   * @return string Texto cifrado en Base64.
   */
  public function encrypt($plainText) {
    $this->validateCipher();

    $encrypted = openssl_encrypt(
      (string)$plainText,
      $this->method,
      $this->secretKey,
      0,
      $this->secretIv
    );

    if ($encrypted === false) {
      throw new RuntimeException('Error al cifrar.');
    }

    return base64_encode($encrypted);
  }

  /**
   * Descifra un texto en Base64.
   *
   * @param string $cipherText Texto cifrado en Base64.
   * @return string|false Texto original o false en caso de error.
   */
  public function decrypt($cipherText) {
    $this->validateCipher();

    $decoded = base64_decode($cipherText, true);
    if ($decoded === false) {
      return false;
    }

    return openssl_decrypt(
      $decoded,
      $this->method,
      $this->secretKey,
      0,
      $this->secretIv
    );
  }

  /**
   * Cifra un valor devolviendo un token alfanumérico seguro para URLs.
   *
   * @param string|int $plainText Valor a cifrar.
   * @return string Token cifrado compatible con URLs.
   */
  public function encryptUrl($plainText) {
    $this->validateCipher();

    $encrypted = openssl_encrypt(
      (string)$plainText,
      $this->method,
      $this->secretKey,
      0,
      $this->secretIv
    );

    if ($encrypted === false) {
      return '';
    }

    return rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');
  }

  /**
   * Descifra un token seguro proveniente de una URL.
   *
   * @param string $cipherText Token cifrado de URL.
   * @return string|false Valor original o false si es inválido.
   */
  public function decryptUrl($cipherText) {
    $this->validateCipher();

    $cipherText = strtr($cipherText, '-_', '+/');
    $pad = strlen($cipherText) % 4;
    if ($pad > 0) {
      $cipherText .= str_repeat('=', 4 - $pad);
    }

    $decoded = base64_decode($cipherText, true);
    if ($decoded === false) {
      return false;
    }

    return openssl_decrypt(
      $decoded,
      $this->method,
      $this->secretKey,
      0,
      $this->secretIv
    );
  }

  // --------------------------------------------------------------------------
  // SECCIÓN: CONVERSIÓN DE BASES
  // --------------------------------------------------------------------------

  /**
   * Convierte un número decimal a una cadena en base personalizada.
   *
   * @param int $number Número a convertir.
   * @param string $mode Alfabeto (lowercase, uppercase, numbers, mixed).
   * @return string Cadena resultante.
   */
  public function b10ToBstr($number, $mode = 'lowercase') {
    if (!isset($this->alphabets[$mode])) {
      throw new InvalidArgumentException('Modo inválido.');
    }

    if ($number === 0) {
      return $this->alphabets[$mode][0];
    }

    $alphabet = $this->alphabets[$mode];
    $base     = strlen($alphabet);
    $result   = '';

    while ($number > 0) {
      $result = $alphabet[$number % $base] . $result;
      $number = intdiv($number, $base);
    }

    return $result;
  }

  /**
   * Convierte una cadena en base personalizada a número decimal.
   *
   * @param string $str Cadena a convertir.
   * @param string $mode Alfabeto utilizado.
   * @return int Número decimal resultante.
   */
  public function bstrToB10($str, $mode = 'lowercase') {
    if (!isset($this->alphabets[$mode])) {
      throw new InvalidArgumentException('Modo inválido.');
    }

    $alphabet = $this->alphabets[$mode];
    $base     = strlen($alphabet);
    $number   = 0;

    foreach (str_split($str) as $char) {
      $pos = strpos($alphabet, $char);
      if ($pos === false) {
        throw new InvalidArgumentException('Carácter inválido.');
      }
      $number = ($number * $base) + $pos;
    }

    return $number;
  }

  // --------------------------------------------------------------------------
  // SECCIÓN: HASHING Y SEGURIDAD DE CONTRASEÑAS
  // --------------------------------------------------------------------------

  /**
   * Genera un hash criptográfico.
   *
   * @param string $value Valor a hashear.
   * @param string $algo Algoritmo (sha256 por defecto).
   * @return string Hash generado.
   */
  public function hash($value, $algo = 'sha256') {
    if (!in_array($algo, hash_algos(), true)) {
      throw new InvalidArgumentException('Algoritmo hash no soportado.');
    }

    return hash($algo, $value);
  }

  /**
   * Verifica la integridad de un hash mediante comparación segura.
   *
   * @param string $value Valor original.
   * @param string $hash Hash a comparar.
   * @param string $algo Algoritmo utilizado.
   * @return bool True si coinciden.
   */
  public function verifyHash($value, $hash, $algo = 'sha256') {
    return hash_equals(hash($algo, $value), $hash);
  }

  /**
   * Genera un hash seguro para contraseñas usando algoritmos del sistema.
   *
   * @param string $password Contraseña en texto plano.
   * @return string Hash generado.
   */
  public function password($password) {
    return password_hash($password, PASSWORD_DEFAULT);
  }

  /**
   * Verifica una contraseña contra su hash.
   *
   * @param string $password Contraseña en texto plano.
   * @param string $hash Hash almacenado.
   * @return bool True si es válida.
   */
  public function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
  }

  /**
   * Comprueba si el hash de la contraseña requiere ser regenerado.
   *
   * @param string $hash Hash a evaluar.
   * @return bool True si requiere rehash.
   */
  public function needsRehash($hash) {
    return password_needs_rehash($hash, PASSWORD_DEFAULT);
  }
}