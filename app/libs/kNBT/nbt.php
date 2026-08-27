<?php

/**
 * nbt.php - NBT standalone loader (universal, safe)
 *
 * Substitua seu antigo nbt.php por este arquivo.
 * API compatível:
 *   - NBT_Service::loadFile($filename)
 *   - NBT_Service::readFilePointer($fp)
 *   - NBT_Service::readString($nbtString)
 *   - NBT_Service::writeFile($filename, NBT_Tag $root, $compressGzip=false)
 *   - NBT_Service::writeFilePointer($fp, NBT_Tag $root, $compressGzip=false)
 *   - NBT_Service::writeString(NBT_Tag $root)
 *
 * Classes públicas:
 *   - NBT_Const, NBT_Tag, NBT_Proto, NBT_DataHandler, NBT_Service, NBT_Utils
 *
 * Compatibilidades:
 *   - Detecta e descomprime GZIP automaticamente (level.dat)
 *   - Tenta fallback para zlib_decode
 *   - Proteções contra tamanhos absurdos / loops infinitos
 *
 * Autor: gerado por Vox 144 (assistente)
 */

///////////////////////////////////////////////////////////////////////////////
// Constantes de tag
///////////////////////////////////////////////////////////////////////////////
class NBT_Const {
	const TAG_END = 0;
	const TAG_BYTE = 1;
	const TAG_SHORT = 2;
	const TAG_INT = 3;
	const TAG_LONG = 4;
	const TAG_FLOAT = 5;
	const TAG_DOUBLE = 6;
	const TAG_BYTE_ARRAY = 7;
	const TAG_STRING = 8;
	const TAG_LIST = 9;
	const TAG_COMPOUND = 10;
	const TAG_INT_ARRAY = 11;
	const TAG_LONG_ARRAY = 12;

	public static function name($type) {
		$map = [
			0 => 'TAG_End',
			1 => 'TAG_Byte',
			2 => 'TAG_Short',
			3 => 'TAG_Int',
			4 => 'TAG_Long',
			5 => 'TAG_Float',
			6 => 'TAG_Double',
			7 => 'TAG_Byte_Array',
			8 => 'TAG_String',
			9 => 'TAG_List',
			10 => 'TAG_Compound',
			11 => 'TAG_Int_Array',
			12 => 'TAG_Long_Array'
		];
		return isset($map[$type]) ? $map[$type] : "Unknown($type)";
	}
}

///////////////////////////////////////////////////////////////////////////////
// Classe Tag
///////////////////////////////////////////////////////////////////////////////
class NBT_Tag {
	protected $type;
	protected $name;
	protected $value;     // scalar or array of Tag for compound/list semantics

	public function __construct(int $type, string $name = '', $value = null) {
		$this->type = $type;
		$this->name = $name;
		$this->value = $value;

		// Normalize for compounds/lists
		if ($type === NBT_Const::TAG_COMPOUND && $value === null) {
			$this->value = [];
		}
		if ($type === NBT_Const::TAG_LIST && $value === null) {
			$this->value = ['child_type' => NBT_Const::TAG_END, 'items' => []];
		}
	}

	// Factory helpers
	public static function tagByte($name, $val) {
		return new self(NBT_Const::TAG_BYTE, $name, (int)$val);
	}
	public static function tagShort($name, $val) {
		return new self(NBT_Const::TAG_SHORT, $name, (int)$val);
	}
	public static function tagInt($name, $val) {
		return new self(NBT_Const::TAG_INT, $name, (int)$val);
	}
	public static function tagLong($name, $val) {
		return new self(NBT_Const::TAG_LONG, $name, $val);
	} // valor pode ser int ou string (64-bit)
	public static function tagFloat($name, $val) {
		return new self(NBT_Const::TAG_FLOAT, $name, (float)$val);
	}
	public static function tagDouble($name, $val) {
		return new self(NBT_Const::TAG_DOUBLE, $name, (float)$val);
	}
	public static function tagByteArray($name, array $bytes) {
		return new self(NBT_Const::TAG_BYTE_ARRAY, $name, array_values($bytes));
	}
	public static function tagString($name, $val) {
		return new self(NBT_Const::TAG_STRING, $name, (string)$val);
	}
	public static function tagList($name, $childType, array $items = []) {
		$t = new self(NBT_Const::TAG_LIST, $name);
		$t->value = ['child_type' => $childType, 'items' => array_values($items)];
		return $t;
	}
	public static function tagCompound($name, array $children = []) {
		$t = new self(NBT_Const::TAG_COMPOUND, $name);
		foreach ($children as $c) {
			if ($c instanceof NBT_Tag) $t->addChild($c);
		}
		return $t;
	}
	public static function tagIntArray($name, array $ints) {
		return new self(NBT_Const::TAG_INT_ARRAY, $name, array_values(array_map('intval', $ints)));
	}
	public static function tagLongArray($name, array $longs) {
		return new self(NBT_Const::TAG_LONG_ARRAY, $name, array_values($longs));
	}

	// Accessors
	public function getType() {
		return $this->type;
	}
	public function getName() {
		return $this->name;
	}
	public function setName($n) {
		$this->name = (string)$n;
	}
	public function getValue() {
		return $this->value;
	}
	public function setValue($v) {
		$this->value = $v;
	}

	// Compound/list helpers
	public function addChild(NBT_Tag $child) {
		if ($this->type !== NBT_Const::TAG_COMPOUND) {
			throw new Exception("addChild only valid for TAG_Compound");
		}
		$this->value[] = $child;
	}

	public function removeChildByName($name) {
		if ($this->type !== NBT_Const::TAG_COMPOUND) throw new Exception("removeChildByName only valid for TAG_Compound");
		$new = [];
		foreach ($this->value as $c) {
			if ($c->getName() !== $name) $new[] = $c;
		}
		$this->value = $new;
	}

	public function findChildByName($name) {
		if ($this->type !== NBT_Const::TAG_COMPOUND) return null;
		foreach ($this->value as $c) {
			if ($c->getName() === $name) return $c;
		}
		return null;
	}

	public function getChildren() {
		if ($this->type === NBT_Const::TAG_COMPOUND) return $this->value;
		if ($this->type === NBT_Const::TAG_LIST) return $this->value['items'];
		return [];
	}

	// Convert to array recursively (useful para APIs JSON)
	public function asArray() {
		switch ($this->type) {
			case NBT_Const::TAG_BYTE:
			case NBT_Const::TAG_SHORT:
			case NBT_Const::TAG_INT:
			case NBT_Const::TAG_LONG:
			case NBT_Const::TAG_FLOAT:
			case NBT_Const::TAG_DOUBLE:
			case NBT_Const::TAG_STRING:
				return $this->value;
			case NBT_Const::TAG_BYTE_ARRAY:
			case NBT_Const::TAG_INT_ARRAY:
			case NBT_Const::TAG_LONG_ARRAY:
				return $this->value;
			case NBT_Const::TAG_LIST:
				$out = [];
				foreach ($this->value['items'] as $item) {
					if ($item instanceof NBT_Tag) $out[] = $item->asArray();
					else $out[] = $item;
				}
				return $out;
			case NBT_Const::TAG_COMPOUND:
				$out = [];
				foreach ($this->value as $c) {
					$out[$c->getName()] = $c->asArray();
				}
				return $out;
			default:
				return null;
		}
	}

	// Debug friendly
	public function __toString() {
		return sprintf('<NBT_Tag %s "%s">', NBT_Const::name($this->type), $this->name);
	}
}

///////////////////////////////////////////////////////////////////////////////
// Leitura/Gravação binária utilitárias (seguras)
///////////////////////////////////////////////////////////////////////////////
class NBT_Proto {
	// Limites configuráveis (ajuste se necessário)
	const MAX_STRING_LEN = 16 * 1024 * 1024; // 16 MB
	const MAX_ARRAY_LEN  = 4 * 1024 * 1024;  // 4M elements
	const MAX_LIST_COUNT = 1000000;          // 1M items
	const MAX_DEPTH = 512;                   // profundidade recursiva

	// Read exactly $len bytes from stream (resource)
	public static function fread_exact($fp, $len) {
		if ($len < 0) throw new Exception("Invalid read length: $len");
		$data = '';
		$startPos = @ftell($fp);
		while (strlen($data) < $len && !feof($fp)) {
			$chunk = fread($fp, $len - strlen($data));
			if ($chunk === false || $chunk === '') break;
			$data .= $chunk;
			// proteção extra contra leituras estranhas
			if (strlen($data) > self::MAX_STRING_LEN * 4) {
				throw new Exception("Refusing to read extremely large block at pos " . ($startPos !== false ? $startPos : 'unknown'));
			}
		}
		if (strlen($data) !== $len) {
			throw new Exception("Unexpected EOF while reading ($len bytes requested, got " . strlen($data) . ") at pos " . (ftell($fp) ?: 'unknown'));
		}
		return $data;
	}

	// Remaining bytes in stream (if available)
	public static function remaining($fp) {
		$meta = @fstat($fp);
		if ($meta && isset($meta['size']) && $meta['size'] > 0) {
			$pos = ftell($fp);
			if ($pos === false) return PHP_INT_MAX;
			return max(0, $meta['size'] - $pos);
		}
		return PHP_INT_MAX;
	}

	// read unsigned short (big-endian)
	public static function readShort($fp) {
		$b = self::fread_exact($fp, 2);
		$un = unpack('n', $b);
		return $un[1];
	}

	// write unsigned short (big-endian)
	public static function writeShort($fp, $val) {
		fwrite($fp, pack('n', $val & 0xFFFF));
	}

	// read int (32-bit big-endian)
	public static function readInt($fp) {
		$b = self::fread_exact($fp, 4);
		$un = unpack('N', $b);
		$v = $un[1];
		if ($v & 0x80000000) $v = - ((~$v & 0xFFFFFFFF) + 1);
		return $v;
	}

	public static function writeInt($fp, $val) {
		$u = $val & 0xFFFFFFFF;
		fwrite($fp, pack('N', $u));
	}

	// read float (32-bit big-endian)
	public static function readFloat($fp) {
		$b = self::fread_exact($fp, 4);
		$un = unpack('G', $b); // big-endian float
		return $un[1];
	}

	public static function writeFloat($fp, $val) {
		fwrite($fp, pack('G', (float)$val));
	}

	// read double (64-bit big-endian)
	public static function readDouble($fp) {
		$b = self::fread_exact($fp, 8);
		$un = unpack('E', $b); // big-endian double
		return $un[1];
	}

	public static function writeDouble($fp, $val) {
		fwrite($fp, pack('E', (float)$val));
	}

	// read 64-bit signed big-endian (TAG_Long)
	public static function readLong($fp) {
		$b = self::fread_exact($fp, 8);
		$parts = unpack('Nhi/Nlo', $b);
		$hi = $parts['hi'];
		$lo = $parts['lo'];
		if (PHP_INT_SIZE >= 8) {
			// safe on 64-bit PHP
			$val = ($hi << 32) | $lo;
			return $val;
		} else {
			// 32-bit PHP: return decimal string using BCMath if available
			if (function_exists('bcadd') && function_exists('bcmul')) {
				$hiPart = bcmul((string)$hi, "4294967296"); // 2^32
				return bcadd($hiPart, (string)$lo);
			} else {
				return sprintf('%u%u', $hi, $lo);
			}
		}
	}

	// write 64-bit signed big-endian
	public static function writeLong($fp, $val) {
		if (PHP_INT_SIZE >= 8) {
			$hi = ($val >> 32) & 0xFFFFFFFF;
			$lo = $val & 0xFFFFFFFF;
			fwrite($fp, pack('N2', $hi, $lo));
		} else {
			if (function_exists('bcdiv') && function_exists('bcmod')) {
				$hi = bcdiv($val, "4294967296", 0);
				$lo = bcmod($val, "4294967296");
				fwrite($fp, pack('N2', intval($hi) & 0xFFFFFFFF, intval($lo) & 0xFFFFFFFF));
			} else {
				$v = (int)$val;
				$hi = ($v >> 32) & 0xFFFFFFFF;
				$lo = $v & 0xFFFFFFFF;
				fwrite($fp, pack('N2', $hi, $lo));
			}
		}
	}

	// read string (length-prefixed, big-endian short)
	public static function readString($fp) {
		$len = self::readShort($fp);
		if ($len === 0) return '';
		if ($len < 0) throw new Exception("Invalid string length: $len");
		$remaining = self::remaining($fp);
		if ($remaining !== PHP_INT_MAX && $len > $remaining) {
			throw new Exception("String length ($len) exceeds remaining bytes ($remaining) in stream");
		}
		if ($len > self::MAX_STRING_LEN) {
			throw new Exception("String length ($len) exceeds MAX_STRING_LEN (" . self::MAX_STRING_LEN . ")");
		}
		$s = self::fread_exact($fp, $len);
		return $s;
	}

	public static function writeString($fp, $str) {
		$len = strlen($str);
		fwrite($fp, pack('n', $len));
		if ($len > 0) fwrite($fp, $str);
	}

	// Read raw bytes
	public static function readBytes($fp, $len) {
		if ($len < 0) throw new Exception("Invalid readBytes length: $len");
		$remaining = self::remaining($fp);
		if ($remaining !== PHP_INT_MAX && $len > $remaining) {
			throw new Exception("readBytes length ($len) exceeds remaining bytes ($remaining) in stream");
		}
		if ($len > self::MAX_ARRAY_LEN) throw new Exception("readBytes length ($len) exceeds MAX_ARRAY_LEN (" . self::MAX_ARRAY_LEN . ")");
		return self::fread_exact($fp, $len);
	}

	public static function writeBytes($fp, $bytes) {
		fwrite($fp, $bytes);
	}
}

///////////////////////////////////////////////////////////////////////////////
// DataHandler (simplificado) - placeholder para compatibilidade de API
///////////////////////////////////////////////////////////////////////////////
class NBT_DataHandler {
	public function decode($data) {
		return $data;
	}
	public function encode($data) {
		return $data;
	}
}

///////////////////////////////////////////////////////////////////////////////
// Serviço principal (parse/serialize)
///////////////////////////////////////////////////////////////////////////////
class NBT_Service {
	protected $dataHandler;

	public function __construct($dataHandler = null) {
		$this->dataHandler = $dataHandler ?: new NBT_DataHandler();
	}

	// Detecta gzip por magic bytes (1F 8B 08)
	protected function isGzip($bytes) {
		return strlen($bytes) >= 3 && substr($bytes, 0, 3) === "\x1F\x8B\x08";
	}

	// Load from filename (handles gzip or raw). Universal and safe.
	public function loadFile($filename) {
		$raw = @file_get_contents($filename);
		if ($raw === false) throw new Exception("Cannot read file: $filename");

		// detect gzip and decompress
		if ($this->isGzip($raw)) {
			$decoded = @gzdecode($raw);
			if ($decoded === false && function_exists('zlib_decode')) {
				$decoded = @zlib_decode($raw);
			}
			if ($decoded === false) throw new Exception("Failed to decompress gzip data from $filename");
			$raw = $decoded;
		}

		// open memory stream for parsing NBT raw data
		$fp = fopen('php://memory', 'r+');
		fwrite($fp, $raw);
		rewind($fp);

		$root = $this->readRootTag($fp);
		fclose($fp);
		return $root;
	}

	// Read from resource pointer (fp) - accepts already decompressed or raw streams
	public function readFilePointer($fp) {
		if (!is_resource($fp)) throw new Exception("readFilePointer expects a resource");
		$raw = stream_get_contents($fp);
		if ($raw === false) throw new Exception("Failed to read from resource");
		// detect gzip in memory
		if ($this->isGzip($raw)) {
			$decoded = @gzdecode($raw);
			if ($decoded === false && function_exists('zlib_decode')) $decoded = @zlib_decode($raw);
			if ($decoded === false) throw new Exception("Failed to decompress stream");
			$raw = $decoded;
		}
		$mem = fopen('php://memory', 'r+');
		fwrite($mem, $raw);
		rewind($mem);
		$root = $this->readRootTag($mem);
		fclose($mem);
		return $root;
	}

	// Read from raw nbt string (binary)
	public function readString($nbtString) {
		$fp = fopen('php://memory', 'r+');
		fwrite($fp, $nbtString);
		rewind($fp);
		$root = $this->readRootTag($fp);
		fclose($fp);
		return $root;
	}

	// read payload by type (no name/type header) — protected, recursive
	protected function readPayloadByType($fp, $type, $depth = 0) {
		if ($depth > NBT_Proto::MAX_DEPTH) throw new Exception("NBT depth exceeded");
		switch ($type) {
			case NBT_Const::TAG_BYTE:
				return unpack('c', NBT_Proto::fread_exact($fp, 1))[1];

			case NBT_Const::TAG_SHORT:
				$v = NBT_Proto::readShort($fp);
				return ($v & 0x8000) ? ($v - 0x10000) : $v;

			case NBT_Const::TAG_INT:
				return NBT_Proto::readInt($fp);

			case NBT_Const::TAG_LONG:
				return NBT_Proto::readLong($fp);

			case NBT_Const::TAG_FLOAT:
				return NBT_Proto::readFloat($fp);

			case NBT_Const::TAG_DOUBLE:
				return NBT_Proto::readDouble($fp);

			case NBT_Const::TAG_BYTE_ARRAY:
				$len = NBT_Proto::readInt($fp);
				if ($len < 0) throw new Exception("Negative byte array length: $len");
				if ($len > NBT_Proto::MAX_ARRAY_LEN) throw new Exception("Byte array length $len exceeds MAX_ARRAY_LEN");
				return array_values(unpack('C*', NBT_Proto::readBytes($fp, $len)));

			case NBT_Const::TAG_STRING:
				return NBT_Proto::readString($fp);

			case NBT_Const::TAG_LIST:
				$childType = ord(NBT_Proto::fread_exact($fp, 1));
				$count = NBT_Proto::readInt($fp);
				if ($count < 0) throw new Exception("Negative list count: $count");
				if ($count > NBT_Proto::MAX_LIST_COUNT) throw new Exception("List count $count exceeds MAX_LIST_COUNT");
				$subitems = [];
				for ($i = 0; $i < $count; $i++) {
					$subitems[] = $this->readPayloadByType($fp, $childType, $depth + 1);
				}
				return ['child_type' => $childType, 'items' => $subitems];

			case NBT_Const::TAG_COMPOUND:

				$compound = [];
				$startPos = ftell($fp);

				$maxCompoundBytes = 16 * 1024 * 1024; // 16 MB por compound
				$maxTagsPerCompound = 50000;          // fail-safe contra loops infinitos
				$tagCount = 0;

				while (true) {

					// 1) Proteção de tamanho físico
					if (ftell($fp) - $startPos > $maxCompoundBytes) {
						// segurança: aborta este compound sem travar
						break;
					}

					// 2) Proteção contra explosão de tags (caso classic de corrupção)
					if ($tagCount++ > $maxTagsPerCompound) {
						break;
					}

					// 3) lê tipo
					$b = fread($fp, 1);
					if ($b === false || $b === '') break;

					$nextType = ord($b);

					// 4) fim normal
					if ($nextType === NBT_Const::TAG_END) break;

					// 5) tipo inválido → aborta de forma segura
					if ($nextType < 1 || $nextType > NBT_Const::TAG_LONG_ARRAY) {
						break;
					}

					// 6) lê tamanho do nome
					$nameLenBin = fread($fp, 2);
					if ($nameLenBin === false || strlen($nameLenBin) < 2) break;

					$nameLen = unpack('n', $nameLenBin)[1];

					// 7) Limite ANTI-DDOS (mods amam nomes gigantes)
					if ($nameLen > 256) {
						// pula sem tentar alocar string gigante
						fseek($fp, $nameLen, SEEK_CUR);
						$name = "oversized_name";
					} else {
						$name = ($nameLen > 0) ? fread($fp, $nameLen) : "";
						if ($name === false || strlen($name) < $nameLen) break;
					}

					if ($name === "DataPacks" || $name === "fml" || $name === "biome_source") {
						try {
							// consome o payload mas não guarda
							$this->readPayloadByType($fp, $nextType, $depth + 1);
						} catch (Throwable $e) {
							break;
						}
						continue;
					}

					if ($name === "dimensions") {
						try {
							// lê o compound inteiro
							$dims = $this->readPayloadByType($fp, $nextType, $depth + 1);

							if (is_array($dims)) {
								$filtered = [];

								foreach ($dims as $k => $tag) {
									// Obtém o nome do filho, seja pela chave do array, seja pela propriedade/método
									$childName = null;

									if (is_string($k) && $k !== '') {
										$childName = $k;
									} elseif (is_object($tag)) {
										if (isset($tag->name) && is_string($tag->name)) {
											$childName = $tag->name;
										} elseif (method_exists($tag, 'getName')) {
											$n = $tag->getName();
											if (is_string($n)) $childName = $n;
										}
									}

									// Mantém apenas filhos cujo nome começa com "minecraft:"
									if (is_string($childName) && strpos($childName, 'minecraft:') === 0) {
										// preserva o formato do array: se vier associativo, mantém chave
										if (is_string($k)) {
											$filtered[$childName] = $tag;
										} else {
											$filtered[] = $tag;
										}
									}
									// Caso contrário, apenas ignora (já consumimos o payload)
								}

								// adiciona só os filtrados ao compound
								$compound[] = new NBT_Tag($nextType, $name, $filtered);
							}
						} catch (Throwable $e) {
							break;
						}
						continue;
					}

					// 8) lê payload com blindagem interna
					try {
						$value = $this->readPayloadByType($fp, $nextType, $depth + 1);
					} catch (Throwable $e) {
						// payload corrompido → aborta sem travar
						break;
					}

					// 9) armazena tag
					$compound[] = new NBT_Tag($nextType, $name, $value);
				}

				return $compound;

			case NBT_Const::TAG_INT_ARRAY:
				$len = NBT_Proto::readInt($fp);
				if ($len < 0) throw new Exception("Negative int array length: $len");
				if ($len > NBT_Proto::MAX_ARRAY_LEN) throw new Exception("Int array length $len exceeds MAX_ARRAY_LEN");
				$out = [];
				for ($i = 0; $i < $len; $i++) $out[] = NBT_Proto::readInt($fp);
				return $out;

			case NBT_Const::TAG_LONG_ARRAY:
				$len = NBT_Proto::readInt($fp);
				if ($len < 0) throw new Exception("Negative long array length: $len");
				if ($len > NBT_Proto::MAX_ARRAY_LEN) throw new Exception("Long array length $len exceeds MAX_ARRAY_LEN");
				$out = [];
				for ($i = 0; $i < $len; $i++) $out[] = NBT_Proto::readLong($fp);
				return $out;

			default:
				throw new Exception("Unsupported payload type $type");
		}
	}

	// Read the root tag in a universal way — tolerates empty root name or missing name
	protected function readRootTag($fp) {
		// read type
		$typeByte = NBT_Proto::fread_exact($fp, 1);
		$type = ord($typeByte);
		if ($type === NBT_Const::TAG_END) {
			return new NBT_Tag(NBT_Const::TAG_END, '', null);
		}

		// Now attempt to read name, but tolerate malformed / absent name for universality.
		// We'll read the short length, but if it looks absurd we'll rollback and use empty name.
		$posBeforeName = ftell($fp);
		try {
			$nameLen = NBT_Proto::readShort($fp);
			if ($nameLen < 0) throw new Exception("Invalid name length $nameLen");
			// sanity: if nameLen is too big relative to remaining bytes, assume root has no name
			$remaining = NBT_Proto::remaining($fp);
			if ($nameLen > 1024 || ($remaining !== PHP_INT_MAX && $nameLen > $remaining)) {
				// rollback
				fseek($fp, $posBeforeName, SEEK_SET);
				$name = '';
			} else {
				$name = ($nameLen === 0) ? '' : NBT_Proto::fread_exact($fp, $nameLen);
			}
		} catch (Exception $e) {
			// rollback and assume empty name (safer)
			@fseek($fp, $posBeforeName, SEEK_SET);
			$name = '';
		}

		// Now read payload of root compound (note: payload is a compound content)
		if ($type !== NBT_Const::TAG_COMPOUND) {
			// not a compound root — but we'll try to parse as generic tag
			$value = $this->readPayloadByType($fp, $type);
			return new NBT_Tag($type, $name, $value);
		}

		// For compound root we use readPayloadByType to get array of NBT_Tag children
		$value = $this->readPayloadByType($fp, $type);
		// value is array of NBT_Tag objects — wrap into root compound Tag
		$root = new NBT_Tag(NBT_Const::TAG_COMPOUND, $name, []);
		if (is_array($value)) {
			foreach ($value as $child) {
				if ($child instanceof NBT_Tag) $root->addChild($child);
			}
		}
		return $root;
	}

	// Write to file path
	public function writeFile($filename, NBT_Tag $root, $compressGzip = false) {
		$nbtString = $this->writeString($root);
		if ($compressGzip) {
			$nbtString = gzencode($nbtString);
		}
		$res = file_put_contents($filename, $nbtString);
		if ($res === false) throw new Exception("Failed to write to $filename");
		return true;
	}

	public function writeFilePointer($fp, NBT_Tag $root, $compressGzip = false) {
		$nbtString = $this->writeString($root);
		if ($compressGzip) $nbtString = gzencode($nbtString);
		fwrite($fp, $nbtString);
	}

	// returns binary string (uncompressed)
	public function writeString(NBT_Tag $root) {
		$fp = fopen('php://memory', 'r+');
		$this->writeTagToStream($fp, $root, true);
		rewind($fp);
		$data = stream_get_contents($fp);
		fclose($fp);
		return $data;
	}

	protected function writeTagToStream($fp, NBT_Tag $tag, $named = true) {
		// write type
		fwrite($fp, chr($tag->getType()));
		if ($tag->getType() === NBT_Const::TAG_END) {
			return;
		}
		if ($named) NBT_Proto::writeString($fp, $tag->getName());

		switch ($tag->getType()) {
			case NBT_Const::TAG_BYTE:
				fwrite($fp, pack('c', $tag->getValue()));
				break;
			case NBT_Const::TAG_SHORT:
				NBT_Proto::writeShort($fp, $tag->getValue());
				break;
			case NBT_Const::TAG_INT:
				NBT_Proto::writeInt($fp, $tag->getValue());
				break;
			case NBT_Const::TAG_LONG:
				NBT_Proto::writeLong($fp, $tag->getValue());
				break;
			case NBT_Const::TAG_FLOAT:
				NBT_Proto::writeFloat($fp, $tag->getValue());
				break;
			case NBT_Const::TAG_DOUBLE:
				NBT_Proto::writeDouble($fp, $tag->getValue());
				break;
			case NBT_Const::TAG_BYTE_ARRAY:
				$arr = $tag->getValue();
				NBT_Proto::writeInt($fp, count($arr));
				// write bytes
				foreach ($arr as $b) fwrite($fp, pack('c', $b));
				break;
			case NBT_Const::TAG_STRING:
				NBT_Proto::writeString($fp, $tag->getValue());
				break;
			case NBT_Const::TAG_LIST:
				$info = $tag->getValue();
				$childType = $info['child_type'];
				$items = $info['items'];
				fwrite($fp, chr($childType));
				NBT_Proto::writeInt($fp, count($items));
				foreach ($items as $item) {
					// items are written unnamed
					$this->writeTagToStream($fp, $item, false);
				}
				break;
			case NBT_Const::TAG_COMPOUND:
				foreach ($tag->getChildren() as $child) {
					$this->writeTagToStream($fp, $child, true);
				}
				// end tag
				fwrite($fp, chr(NBT_Const::TAG_END));
				break;
			case NBT_Const::TAG_INT_ARRAY:
				$arr = $tag->getValue();
				NBT_Proto::writeInt($fp, count($arr));
				foreach ($arr as $v) NBT_Proto::writeInt($fp, $v);
				break;
			case NBT_Const::TAG_LONG_ARRAY:
				$arr = $tag->getValue();
				NBT_Proto::writeInt($fp, count($arr));
				foreach ($arr as $v) NBT_Proto::writeLong($fp, $v);
				break;
			default:
				throw new Exception("Unsupported tag type in write: " . $tag->getType());
		}
	}
}

///////////////////////////////////////////////////////////////////////////////
// Pequenos utilitários para conversões entre Tag <-> array
///////////////////////////////////////////////////////////////////////////////
class NBT_Utils {
	// Converte estrutura de Tag (root compound) para array recursivo (sem tipos)
	public static function tagToArray(NBT_Tag $tag) {
		return $tag->asArray();
	}

	// Cria Tag a partir de uma estrutura array interpretada
	// Espera um associative array representando compound: ['Name' => value, ...]
	public static function arrayToTag($name, $data) {
		// If scalar types -> try to infer
		if (is_null($data)) {
			return new NBT_Tag(NBT_Const::TAG_STRING, $name, '');
		} elseif (is_int($data)) {
			return NBT_Tag::tagInt($name, $data);
		} elseif (is_float($data)) {
			return NBT_Tag::tagDouble($name, $data);
		} elseif (is_string($data)) {
			return NBT_Tag::tagString($name, $data);
		} elseif (is_array($data)) {
			// Distinguish associative (compound) vs numeric (list/array)
			$isAssoc = false;
			$i = 0;
			foreach ($data as $k => $v) {
				if ($k !== $i) {
					$isAssoc = true;
					break;
				}
				$i++;
			}
			if ($isAssoc) {
				// compound
				$compound = NBT_Tag::tagCompound($name, []);
				foreach ($data as $k => $v) {
					$compound->addChild(self::arrayToTag($k, $v));
				}
				return $compound;
			} else {
				// list (we convert to list of strings/ints etc as TAG_List of Strings for simplicity)
				$items = [];
				foreach ($data as $v) $items[] = self::arrayToTag('', $v);
				$list = NBT_Tag::tagList($name, NBT_Const::TAG_STRING, $items);
				return $list;
			}
		} else {
			// fallback
			return NBT_Tag::tagString($name, (string)$data);
		}
	}
}
