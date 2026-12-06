<?php

use App\Support\PosixShell;

test('shell arguments are enclosed in POSIX single quotes', function () {
    expect(PosixShell::quote('/home/forge/example/current'))
        ->toBe("'/home/forge/example/current'");
});

test('apostrophes cannot break out of a quoted shell argument', function () {
    expect(PosixShell::quote("/home/forge/O'Brien; touch /tmp/unsafe"))
        ->toBe("'/home/forge/O'\"'\"'Brien; touch /tmp/unsafe'");
});

test('null bytes are refused in shell arguments', function () {
    expect(fn () => PosixShell::quote("safe\0unsafe"))
        ->toThrow(InvalidArgumentException::class);
});
