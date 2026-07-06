<?php
class Personaje
{
    private $vida = 100;

    public function recibirDanio($n)
    {
        $this->vida -= $n;
    }

    public function curar($n)
    {
        $this->vida += $n;
    }

    public function getVida()
    {
        return $this->vida;
    }
}
