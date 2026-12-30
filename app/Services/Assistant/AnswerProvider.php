<?php

namespace App\Services\Assistant;

/** Furnizor opțional de formulare a răspunsului. Primește doar întrebarea redactată și fragmentele publice aprobate. */
interface AnswerProvider
{
    /**
     * @param  array<int, array{text:string,title:string,url:?string}>  $snippets
     * @return string|null textul răspunsului, sau null dacă furnizorul nu poate răspunde (se folosește varianta locală)
     */
    public function answer(string $question, array $snippets, string $locale, string $assistantName): ?string;
}
