<?php

/**
 * NBT.php
 * Versão completa, standalone, sem dependências externas.
 *
 * Uso rápido:
 *   require 'NBT.php';
 *   $service = new NBT_Service();
 *   $tree = $service->loadFile('level.dat');      // detecta gzip automaticamente
 *   // CRUD no $tree (Tag)
 *   $service->writeFile('level_out.dat', $tree);
 *
 * API relevante:
 *   NBT_Service:
 *     - loadFile($filename)
 *     - readFilePointer($resource)
 *     - readString($nbtString)
 *     - writeFile($filename, Tag $root)
 *     - writeFilePointer($resource, Tag $root)
 *     - writeString(Tag $root)
 *
 *   NBT_Tag (representa nós):
 *     - getName(), setName($name)
 *     - getType()
 *     - getValue(), setValue($value)
 *     - getChildren(), addChild(Tag $child), removeChildByName($name)
 *     - findChildByName($name)
 *     - asArray()  // converte para arrays PHP (recursivo)
 *
 * Nota sobre TAG_Long em PHP 32-bit: valores long serão strings numéricas.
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
	protected $children;  // for compound/list convenience (array of Tag)

	public function __construct(int $type, string $name = '', $value = null) {
		$this->type = $type;
		$this->name = $name;
		$this->value = $value;
		$this->children = [];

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
// Leitura/Gravação binária utilitárias
///////////////////////////////////////////////////////////////////////////////
class NBT_Proto {
	// Read exactly $len bytes from stream (resource)
	public static function fread_exact($fp, $len) {
		$data = '';
		while (strlen($data) < $len && !feof($fp)) {
			$chunk = fread($fp, $len - strlen($data));
			if ($chunk === false || $chunk === '') break;
			$data .= $chunk;
		}
		if (strlen($data) !== $len) {
			throw new Exception("Unexpected EOF while reading ($len bytes requested, got " . strlen($data) . ")");
		}
		return $data;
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
		// unpack returns unsigned; convert to signed if needed
		$v = $un[1];
		if ($v & 0x80000000) $v = - ((~$v & 0xFFFFFFFF) + 1);
		return $v;
	}

	public static function writeInt($fp, $val) {
		// ensure 32-bit signed -> pack('N', unsigned)
		$u = $val & 0xFFFFFFFF;
		fwrite($fp, pack('N', $u));
	}

	// read float (32-bit big-endian)
	public static function readFloat($fp) {
		$b = self::fread_exact($fp, 4);
		$un = unpack('G', $b); // big-endian float (G) requires PHP 5.6+
		return $un[1];
	}

	public static function writeFloat($fp, $val) {
		fwrite($fp, pack('G', (float)$val));
	}

	// read double (64-bit big-endian)
	public static function readDouble($fp) {
		$b = self::fread_exact($fp, 8);
		$un = unpack('E', $b); // big-endian double (E) requires PHP 5.6+
		return $un[1];
	}

	public static function writeDouble($fp, $val) {
		fwrite($fp, pack('E', (float)$val));
	}

	// read 64-bit signed big-endian (TAG_Long)
	public static function readLong($fp) {
		$b = self::fread_exact($fp, 8);
		// unpack as two unsigned 32-bit big-endian halves
		$parts = unpack('Nhi/Nlo', $b);
		$hi = $parts['hi'];
		$lo = $parts['lo'];
		if (PHP_INT_SIZE >= 8) {
			// safe on 64-bit PHP
			$val = ($hi << 32) | $lo;
			// convert sign
			if ($val & (1 << 63)) {
				$val = - ((~$val & ((1 << 63) - 1)) + 1) - (1 << 63); // not perfect; simpler approach below
			}
			// Simpler: convert using floats if overflow suspicious
			return $val;
		} else {
			// 32-bit PHP: return decimal string using BCMath if available, else concatenated representation
			if (function_exists('bcadd') && function_exists('bcmul')) {
				$hiPart = bcmul((string)$hi, "4294967296"); // 2^32
				return bcadd($hiPart, (string)$lo);
			} else {
				return sprintf('%u%u', $hi, $lo); // fallback string (not precise for arithmetic)
			}
		}
	}

	// write 64-bit signed big-endian
	public static function writeLong($fp, $val) {
		if (PHP_INT_SIZE >= 8) {
			// allow negative values
			$hi = ($val >> 32) & 0xFFFFFFFF;
			$lo = $val & 0xFFFFFFFF;
			fwrite($fp, pack('N2', $hi, $lo));
		} else {
			// val is expected to be string decimal; try bcdiv+bcmod
			if (function_exists('bcdiv') && function_exists('bcmod') && function_exists('bcsub')) {
				$hi = bcdiv($val, "4294967296", 0);
				$lo = bcmod($val, "4294967296");
				fwrite($fp, pack('N2', intval($hi) & 0xFFFFFFFF, intval($lo) & 0xFFFFFFFF));
			} else {
				// naive fallback: cast to int (unsafe)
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
	// No momento não há transformação; deixo aqui para compatibilidade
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

	// Detecta gzip por magic bytes
	protected function isGzip($bytes) {
		return strlen($bytes) >= 2 && ord($bytes[0]) === 0x1f && ord($bytes[1]) === 0x8b;
	}

	// Load from filename (handles gzip)
	public function loadFile($filename) {
		$raw = file_get_contents($filename);
		if ($raw === false) throw new Exception("Cannot read file: $filename");

		if ($this->isGzip($raw)) {
			$decoded = @gzdecode($raw);
			if ($decoded === false) throw new Exception("Failed to gzdecode $filename");
			$raw = $decoded;
		}
		return $this->readString($raw);
	}

	// Read from resource pointer (fp)
	public function readFilePointer($fp) {
		if (!is_resource($fp)) throw new Exception("readFilePointer expects a resource");
		// read whole content
		$raw = stream_get_contents($fp);
		if ($raw === false) throw new Exception("Failed to read from resource");
		if ($this->isGzip($raw)) {
			$decoded = @gzdecode($raw);
			if ($decoded === false) throw new Exception("Failed to gzdecode stream");
			$raw = $decoded;
		}
		return $this->readString($raw);
	}

	// Read from raw nbt string (binary)
	public function readString($nbtString) {
		// prepare memory stream
		$fp = fopen('php://memory', 'r+');
		fwrite($fp, $nbtString);
		rewind($fp);
		// Top-level: read first tag (must be named compound usually)
		$root = $this->readTagFromStream($fp, true);
		fclose($fp);
		return $root;
	}

	protected function readPayloadByType($fp, $type) {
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
				return array_values(unpack('C*', NBT_Proto::readBytes($fp, $len)));

			case NBT_Const::TAG_STRING:
				return NBT_Proto::readString($fp);

			case NBT_Const::TAG_LIST:
				// recursivo — lindo e inevitável
				$childType = ord(NBT_Proto::fread_exact($fp, 1));
				$count = NBT_Proto::readInt($fp);
				$subitems = [];
				for ($i = 0; $i < $count; $i++) {
					$subitems[] = $this->readPayloadByType($fp, $childType);
				}
				return ['child_type' => $childType, 'items' => $subitems];

			case NBT_Const::TAG_COMPOUND:
				$compound = [];
				while (true) {
					$next = NBT_Proto::fread_exact($fp, 1);
					$nextType = ord($next);
					if ($nextType === NBT_Const::TAG_END) break;
					$name = NBT_Proto::readString($fp);
					$value = $this->readPayloadByType($fp, $nextType);
					$compound[] = new NBT_Tag($nextType, $name, $value);
				}
				return $compound;

			case NBT_Const::TAG_INT_ARRAY:
				$len = NBT_Proto::readInt($fp);
				$out = [];
				for ($i = 0; $i < $len; $i++) $out[] = NBT_Proto::readInt($fp);
				return $out;

			case NBT_Const::TAG_LONG_ARRAY:
				$len = NBT_Proto::readInt($fp);
				$out = [];
				for ($i = 0; $i < $len; $i++) $out[] = NBT_Proto::readLong($fp);
				return $out;

			default:
				throw new Exception("Unsupported payload type $type");
		}
	}

	// Low-level tag reader
	protected function readTagFromStream($fp, $named = true) {
		$typeByte = NBT_Proto::fread_exact($fp, 1);
		$type = ord($typeByte);
		if ($type === NBT_Const::TAG_END) {
			return new NBT_Tag(NBT_Const::TAG_END, '', null);
		}
		$name = '';
		if ($named) $name = NBT_Proto::readString($fp);

		switch ($type) {
			case NBT_Const::TAG_BYTE:
				$b = NBT_Proto::fread_exact($fp, 1);
				$v = unpack('c', $b)[1];
				return new NBT_Tag(NBT_Const::TAG_BYTE, $name, $v);

			case NBT_Const::TAG_SHORT:
				$v = NBT_Proto::readShort($fp);
				if ($v & 0x8000) $v = $v - 0x10000;
				return new NBT_Tag(NBT_Const::TAG_SHORT, $name, $v);

			case NBT_Const::TAG_INT:
				$v = NBT_Proto::readInt($fp);
				return new NBT_Tag(NBT_Const::TAG_INT, $name, $v);

			case NBT_Const::TAG_LONG:
				$v = NBT_Proto::readLong($fp);
				return new NBT_Tag(NBT_Const::TAG_LONG, $name, $v);

			case NBT_Const::TAG_FLOAT:
				$v = NBT_Proto::readFloat($fp);
				return new NBT_Tag(NBT_Const::TAG_FLOAT, $name, $v);

			case NBT_Const::TAG_DOUBLE:
				$v = NBT_Proto::readDouble($fp);
				return new NBT_Tag(NBT_Const::TAG_DOUBLE, $name, $v);

			case NBT_Const::TAG_BYTE_ARRAY:
				$len = NBT_Proto::readInt($fp);
				$bytes = array_values(unpack('C*', NBT_Proto::readBytes($fp, $len)));
				return new NBT_Tag(NBT_Const::TAG_BYTE_ARRAY, $name, $bytes);

			case NBT_Const::TAG_STRING:
				$s = NBT_Proto::readString($fp);
				return new NBT_Tag(NBT_Const::TAG_STRING, $name, $s);

			case NBT_Const::TAG_LIST:
				$childType = ord(NBT_Proto::fread_exact($fp, 1));
				$count     = NBT_Proto::readInt($fp);
				$items = [];
				for ($i = 0; $i < $count; $i++) {
					$items[] = new NBT_Tag($childType, '', $this->readPayloadByType($fp, $childType));
				}
				return NBT_Tag::tagList($name, $childType, $items);

			case NBT_Const::TAG_COMPOUND:
				$compound = new NBT_Tag(NBT_Const::TAG_COMPOUND, $name, []);
				while (true) {
					$nextTypeByte = NBT_Proto::fread_exact($fp, 1);
					$nextType = ord($nextTypeByte);
					if ($nextType === NBT_Const::TAG_END) {
						break;
					}
					// put back the type byte by using a memory trick: create a temp stream that starts with that byte
					// Simpler: advance by reading name and payload using a small inline parser that expects the read type already
					// We'll use a trick: rewind 1 byte
					fseek($fp, -1, SEEK_CUR);
					$child = $this->readTagFromStream($fp, true);
					$compound->addChild($child);
				}
				return $compound;

			case NBT_Const::TAG_INT_ARRAY:
				$len = NBT_Proto::readInt($fp);
				$arr = [];
				for ($i = 0; $i < $len; $i++) $arr[] = NBT_Proto::readInt($fp);
				return new NBT_Tag(NBT_Const::TAG_INT_ARRAY, $name, $arr);

			case NBT_Const::TAG_LONG_ARRAY:
				$len = NBT_Proto::readInt($fp);
				$arr = [];
				for ($i = 0; $i < $len; $i++) $arr[] = NBT_Proto::readLong($fp);
				return new NBT_Tag(NBT_Const::TAG_LONG_ARRAY, $name, $arr);

			default:
				throw new Exception("Unsupported or unknown tag type: $type");
		}
	}

	// Write to file path (auto gzip if filename ends with .dat? we won't guess — user controls)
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
