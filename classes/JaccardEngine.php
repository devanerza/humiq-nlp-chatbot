<?php

final class JaccardEngine
{
    /** @param string[] $a @param string[] $b */
    public function score(array $a, array $b): float
    {
        $a = array_unique($a);
        $b = array_unique($b);
        $union = count(array_unique(array_merge($a, $b)));
        if ($union === 0) {
            return 0.0;
        }
        $inter = count(array_intersect($a, $b));
        return round($inter / $union, 4);
    }
}
