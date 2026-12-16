@props(['name'])
{{ svg('lucide-'.$name, $attributes->merge(['class'=>'shrink-0','aria-hidden'=>'true'])->getAttributes()) }}
