<?php
namespace GT\DataObject\Test;

use DateTime;
use DateTimeInterface;
use Error;
use GT\DataObject\DataObject;
use PHPUnit\Framework\TestCase;
use stdClass;
use Throwable;
use TypeError;

class DataObjectTest extends TestCase {
	public function testGetArrayPreservesNullValuesWhenNullTypeRequested():void {
		$sut = (new DataObject())->with("items", [null, null]);
		self::assertSame([null, null], $sut->getArray("items", "null"));
	}

	public function testGetArrayConvertsNestedDataObject():void {
		$nested = (new DataObject())->with("name", "Ada");
		$sut = (new DataObject())->with("nested", $nested);
		self::assertSame(["name" => "Ada"], $sut->getArray("nested"));
	}

	public function testGetArrayRejectsUnknownType():void {
		$sut = (new DataObject())->with("items", [1]);
		self::expectException(TypeError::class);
		self::expectExceptionMessage("Invalid type: MissingDataObjectType does not exist.");
		$sut->getArray("items", "MissingDataObjectType");
	}

	public function testGetArrayRejectsWrongObjectClass():void {
		$sut = (new DataObject())->with("items", [new stdClass()]);
		self::expectException(TypeError::class);
		self::expectExceptionMessage("Array index 0 must be of type DateTimeInterface, stdClass given");
		$sut->getArray("items", DateTimeInterface::class);
	}

	public function testGetArrayRejectsScalarForObjectType():void {
		$sut = (new DataObject())->with("items", [42]);
		self::expectException(TypeError::class);
		self::expectExceptionMessage("Array index 0 must be of type DateTimeInterface, integer given");
		$sut->getArray("items", DateTimeInterface::class);
	}

	public function testGetArrayCastsEachValueToArray():void {
		$sut = (new DataObject())->with("items", ["first", 2]);
		self::assertSame([["first"], [2]], $sut->getArray("items", "array"));
	}

	public function testGetEmpty() {
		$sut = new DataObject();
		self::assertNull($sut->get("nothing"));
	}

	public function testWith() {
		$key = uniqid("key-");
		$value = uniqid("value-");

		$sut = new DataObject();
		$sutOriginal = $sut;

		$sut = $sut->with($key, $value);
		self::assertEquals($value, $sut->get($key));
		self::assertNull($sutOriginal->get($key));
	}

	public function testWithout() {
		$key = uniqid("key-");
		$value = uniqid("value-");

		$sut = new DataObject();

		$sut = $sut->with($key, $value);
		$sutWith = $sut;

		$sut = $sut->without($key);

		self::assertNull($sut->get($key));
		self::assertEquals($value, $sutWith->get($key));
	}

	public function testGetWithString() {
		$sut = new DataObject();
		$sut = $sut->with("example-key", "example-value");
		self::assertEquals("example-value", $sut->get("example-key"));
	}

	public function testGetWithSelf() {
		$inner = new DataObject();
		$inner = $inner->with("nested-key", "nested-value");
		$sut = new DataObject();
		$sut = $sut->with("nested", $inner);
		self::assertEquals("nested-value", $sut->get("nested")->get("nested-key"));
	}

	public function testGetObject() {
		$inner = new DataObject();
		$inner = $inner->with("nested-key", "nested-value");
		$sut = new DataObject();
		$sut = $sut->with("nested", $inner);
		self::assertEquals(
			"nested-value",
			$sut->getObject("nested")->getString("nested-key")
		);
	}

	public function testGetObjectNoMatch() {
		$sut = new DataObject();
		self::assertNull($sut->getObject("nothing"));
	}

	public function testGetStringFromInt() {
		$value = rand(1_000, 9_999);
		$stringValue = (string)$value;

		$sut = new DataObject();
		$sut = $sut->with("example", $value);

		self::assertSame($stringValue, $sut->getString("example"));
	}

	public function testGetStringFromFloat() {
		$value = rand(1_000, 9_999) * 3.14159;
		$stringValue = (string)$value;

		$sut = new DataObject();
		$sut = $sut->with("example", $value);

		self::assertSame($stringValue, $sut->getString("example"));
	}

	public function testGetStringFromBool() {
		$sut = (new DataObject())
			->with("this-is-true", true)
			->with("this-is-false", false);

		self::assertSame("1", $sut->getString("this-is-true"));
		self::assertSame("", $sut->getString("this-is-false"));
	}

	public function testGetStringNull() {
		$sut = new DataObject();
		self::assertNull($sut->getString("nothing"));
	}

	public function testGetStringFromDateTime() {
		$sut = (new DataObject())
			->with("dt", new DateTime());

		$exception = null;

		try {
			$data = $sut->getString("dt");
		}
		catch(Throwable $exception) {}

		self::assertInstanceOf(Error::class, $exception);
		self::assertSame("Object of class DateTime could not be converted to string", $exception->getMessage());
	}

	public function testGetIntFromString() {
		$sut = (new DataObject())
			->with("one", "1")
			->with("two", "2")
			->with("pi", "3.14159");

		self::assertSame(1, $sut->getInt("one"));
		self::assertSame(2, $sut->getInt("two"));
		self::assertSame(3, $sut->getInt("pi"));
	}

	public function testGetIntFromFloat() {
		$sut = (new DataObject())->with("pi", 3.14159);
		self::assertSame(3, $sut->getInt("pi"));
	}

	public function testGetIntFromBool() {
		$sut = (new DataObject())
			->with("this-is-true", true)
			->with("this-is-false", false);

		self::assertSame(1, $sut->getInt("this-is-true"));
		self::assertSame(0, $sut->getInt("this-is-false"));
	}

	public function testGetIntNull() {
		$sut = new DataObject();
		self::assertNull($sut->getInt("nothing"));
	}

	public function testGetFloatFromString() {
		$sut = (new DataObject())
			->with("pi", "3.14159");

		self::assertSame(3.14159, $sut->getFloat("pi"));
	}

	public function testGetFloatFromInt() {
		$sut = (new DataObject())
			->with("one", 1);

		self::assertSame(1.00, $sut->getFloat("one"));
	}

	public function testGetFloatFromBool() {
		$sut = (new DataObject())
			->with("this-is-true", true)
			->with("this-is-false", false);

		self::assertSame(1.00, $sut->getFloat("this-is-true"));
		self::assertSame(0.00, $sut->getFloat("this-is-false"));
	}

	public function testGetBoolFromString() {
		$sut = (new DataObject())
			->with("non-empty", "something")
			->with("empty", "");

		self::assertTrue($sut->getBool("non-empty"));
		self::assertFalse($sut->getBool("empty"));
	}

	public function testGetBoolFromInt() {
		$sut = (new DataObject())
			->with("zero", 0)
			->with("one", 1)
			->with("two", 2);

		self::assertFalse($sut->getBool("zero"));
		self::assertTrue($sut->getBool("one"));
		self::assertTrue($sut->getBool("two"));
	}

	public function testGetBoolFromFloat() {
		$sut = (new DataObject())
			->with("zero", 0.00)
			->with("pi", 3.14159);

		self::assertFalse($sut->getBool("zero"));
		self::assertTrue($sut->getBool("pi"));
	}

	public function testGetDateTimeFromInt() {
		$sut = (new DataObject())
			->with("epoch", 0)
			->with("birthday", 576264065);

		$epochDateTime = new DateTime();
		$epochDateTime->setTimestamp(0);
		self::assertEquals($epochDateTime, $sut->getDateTime("epoch"));

		$birthdayDateTime = new DateTime("5th April 1988 17:21:05");
		self::assertEquals($birthdayDateTime, $sut->getDateTime("birthday"));
	}

	public function testGetDateTimeFromFloat() {
		$sut = (new DataObject())
			->with("precise-time", 576264065.105);

		$dateTime = $sut->getDateTime("precise-time");
		self::assertEquals(105, $dateTime->format("v"));
	}

	public function testGetDateTimeFromString() {
		$epochDateString = "1st Jan 1970 00:00:00";
		$birthdayDateString = "5th Apr 1988 17:21:05";

		$sut = (new DataObject())
			->with("epoch", $epochDateString)
			->with("birthday", $birthdayDateString);

		self::assertEquals(
			$epochDateString,
			$sut->getDateTime("epoch")->format("jS M Y H:i:s")
		);
		self::assertEquals(
			$birthdayDateString,
			$sut->getDateTime("birthday")->format("jS M Y H:i:s")
		);
	}

	public function testGetDateTime() {
		$dob = new DateTime("5th April 1988 17:21:05");
		$sut = (new DataObject())
			->with("dob", $dob);
		self::assertSame($dob, $sut->getDateTime("dob"));
	}

	public function testAsArray() {
		$doubleNested = (new DataObject())
			->with("leaf-key-1", "leaf-value-1")
			->with("leaf-key-2", "leaf-value-2");

		$nested = (new DataObject())
			->with("score", 77.4)
			->with("code", "AAA")
			->with("nested-data", $doubleNested);

		$sut = (new DataObject())
			->with("name", "example")
			->with("id", 123)
			->with("data", $nested);

		$array = $sut->asArray();
		self::assertArrayHasKey("id", $array);
		self::assertArrayHasKey("name", $array);
		self::assertArrayHasKey("data", $array);

		self::assertIsArray($array["data"]);
		self::assertArrayHasKey("score", $array["data"]);
		self::assertArrayHasKey("code", $array["data"]);

		self::assertIsArray($array["data"]["nested-data"]);
		self::assertArrayHasKey("leaf-key-1", $array["data"]["nested-data"]);
		self::assertArrayHasKey("leaf-key-2", $array["data"]["nested-data"]);
	}

	public function testAsObject() {
		$doubleNested = (new DataObject())
			->with("leafKey1", "leaf-value-1")
			->with("leafKey2", "leaf-value-2");

		$nested = (new DataObject())
			->with("score", 77.4)
			->with("code", "AAA")
			->with("nestedData", $doubleNested);

		$sut = (new DataObject())
			->with("name", "example")
			->with("id", 123)
			->with("data", $nested);

		$object = $sut->asObject();
		self::assertEquals(123, $object->id);
		self::assertEquals("example", $object->name);
		self::assertIsObject($object->data);
		self::assertEquals(77.4, $object->data->score);
		self::assertEquals("AAA", $object->data->code);
		self::assertIsObject($object->data->nestedData);
		self::assertEquals("leaf-value-1", $object->data->nestedData->leafKey1);
		self::assertEquals("leaf-value-2", $object->data->nestedData->leafKey2);
	}

	public function testContains() {
		$sut = (new DataObject())
			->with("name", "example")
			->with("id", 123);

		self::assertTrue($sut->contains("name"));
		self::assertTrue($sut->contains("id"));
		self::assertFalse($sut->contains("address"));
	}

	public function testTypeof() {
		$obj = new StdClass();
		$dateTime = new DateTime();

		$sut = (new DataObject())
			->with("name", "example")
			->with("id", 123)
			->with("size", 2_347.467)
			->with("isSecure", true)
			->with("container", $obj)
			->with("dispatchDate", $dateTime)
			->with("nothing", null);

		self::assertEquals("string", $sut->typeof("name"));
		self::assertEquals("int", $sut->typeof("id"));
		self::assertEquals("float", $sut->typeof("size"));
		self::assertEquals("bool", $sut->typeof("isSecure"));
		self::assertEquals("stdClass", $sut->typeof("container"));
		self::assertEquals("DateTime", $sut->typeof("dispatchDate"));
		self::assertEquals("null", $sut->typeof("nothing"));
		self::assertNull($sut->typeof("address"));
	}

	public function testJsonSerialize() {
		$obj = new StdClass();
		$obj->nestedKey = "nestedValue";
		$dateTime = new DateTime();

		$sut = (new DataObject())
			->with("name", "example")
			->with("id", 123)
			->with("size", 2_347.467)
			->with("isSecure", true)
			->with("container", $obj)
			->with("dispatchDate", $dateTime)
			->with("nothing", null);
		$json = json_encode($sut);

		self::assertStringContainsString('"name":"example"', $json);
		self::assertStringContainsString('"id":123', $json);
		self::assertStringContainsString('"size":2347.467', $json);
		self::assertStringContainsString('"isSecure":true', $json);
		self::assertStringContainsString('"container":{"nestedKey":"nestedValue"}', $json);
		self::assertStringContainsString('"nothing":null', $json);

		$obj = json_decode($json);
		self::assertStringContainsString(
			$dateTime->format("Y-m-d H:i:s.u"),
			$obj->dispatchDate->date
		);
	}

	public function testGetArrayFixedTypeInt() {
		$timestampArray = [
			49997,
			50000,
			49999,
			50004,
			50001,
		];
		$sut = (new DataObject())
			->with("timestamps", $timestampArray);
		$array = $sut->getArray("timestamps", "int");

		foreach($array as $i => $value) {
			self::assertIsInt($value);
		}

		self::assertEquals(count($timestampArray), $i + 1);
	}

	public function testGetArrayFixedTypeInt_typeError() {
		$timestampArray = [
			49997,
			50000,
			49999,
			"50003",
			50001,
		];
		$sut = (new DataObject())
			->with("timestamps", $timestampArray);

		$array = $sut->getArray("timestamps", "int");
		foreach($array as $i => $value) {
			if($i === 3) {
				self::assertSame(50003, $value);
			}

			self::assertIsInt($value);
		}
	}

	public function testGetArrayFixedTypeFloat() {
		$timestampArray = [
			49997.24567,
			50000.28356,
			49999.92846,
			50004.89137,
			50001.10239,
		];
		$sut = (new DataObject())
			->with("timestamps", $timestampArray);
		$array = $sut->getArray("timestamps", "float");
		foreach($array as $i => $value) {
			self::assertIsFloat($value);
		}
	}

	public function testGetArrayFixedTypeBool() {
		$timestampArray = [
			true,
			false,
			true,
			false,
			false,
		];
		$sut = (new DataObject())
			->with("timestamps", $timestampArray);
		$array = $sut->getArray("timestamps", "bool");
		foreach($array as $i => $value) {
			self::assertIsBool($value);
		}
	}

	public function testGetArrayFixedTypeString() {
		$wordsArray = [
			"one",
			"two",
			"three",
			"four",
			"five",
		];
		$sut = (new DataObject())
			->with("words", $wordsArray);
		$array = $sut->getArray("words", "string");
		foreach($array as $i => $value) {
			self::assertIsString($value);
		}
	}

	public function testGetArrayFixedTypeString_typeErrorWithDateTime() {
		$wordsArray = [
			"one",
			"two",
			"three",
			new DateTime("2222-02-22"),
			"five",
		];
		$sut = (new DataObject())
			->with("words", $wordsArray);
		self::expectExceptionMessage("Object of class DateTime could not be converted to string");
		$sut->getArray("words", "string");
	}

	public function testGetArrayFixedTypeDateTime() {
		$dateArray = [
			new DateTime("1st Jan 1970 00:00:00"),
			new DateTime("5th Apr 1988 17:21:05"),
		];
		$sut = (new DataObject())
			->with("dates", $dateArray);
		$array = $sut->getArray("dates", DateTimeInterface::class);
		foreach($array as $i => $value) {
			self::assertInstanceOf(DateTime::class, $value);
		}
	}

	public function testGetArrayFixedTypesMismatch() {
		$timestampArray = [
			49997,
			50000,
			49999.0000000000000000000000001, // How did this get here?
			50004,
			50001,
		];
		$sut = (new DataObject())
			->with("timestamps", $timestampArray);
		$array = $sut->getArray("timestamps", "int");
		self::assertSame(49999, $array[2]);
	}

	public function testGetArray_nullableType():void {
		$sut = (new DataObject())
			->with("key1", [1, 2, 3]);
		self::assertSame([1, 2, 3], $sut->getArray("key1", "int"));
		self::assertNull($sut->getArray("key2", "int"));
	}
}
