<?php

namespace Tests\Unit;

use App\Support\MexicanPhone;
use PHPUnit\Framework\TestCase;

class MexicanPhoneTest extends TestCase
{
    public function test_formatea_y_genera_enlace(): void
    {
        foreach (['8717811541', '871 781 1541', '+52 871 781 1541', '528717811541'] as $input) {
            $phone = MexicanPhone::parse($input);
            $this->assertSame('871 781 1541', $phone->display(), $input);
            $this->assertSame('https://wa.me/528717811541', $phone->whatsappUrl());
        }
    }

    public function test_rechaza_numeros_invalidos(): void
    {
        foreach ([null, '', '12345', '871781154', '+1 555 123 4567 8'] as $input) {
            $this->assertNull(MexicanPhone::parse($input));
        }
    }
}
