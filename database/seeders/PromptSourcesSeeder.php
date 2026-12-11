<?php

namespace Database\Seeders;

use App\Models\PromptSource;
use Illuminate\Database\Seeder;

class PromptSourcesSeeder extends Seeder
{
    public function run(): void
    {
        PromptSource::firstOrCreate(['url' => 'https://github.com/f/prompts.chat'], [
            'name' => 'prompts.chat', 'license' => 'CC0-1.0',
            'license_notes' => 'Prompt data only (prompts.csv / PROMPTS.md). Review https://github.com/f/prompts.chat/blob/main/LICENSE before enabling. Site code and authored documentation use a separate license.',
            'is_enabled' => false, 'reuse_approved' => false,
        ]);

        PromptSource::firstOrCreate(['url' => 'https://github.com/danielmiessler/fabric'], [
            'name' => 'Fabric patterns', 'license' => 'MIT',
            'license_notes' => 'MIT License

Copyright (c) 2012-2024 Scott Chacon and others

Permission is hereby granted, free of charge, to any person obtaining
a copy of this software and associated documentation files (the
"Software"), to deal in the Software without restriction, including
without limitation the rights to use, copy, modify, merge, publish,
distribute, sublicense, and/or sell copies of the Software, and to
permit persons to whom the Software is furnished to do so, subject to
the following conditions:

The above copyright notice and this permission notice shall be
included in all copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND,
EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF
MERCHANTABILITY, FITNESS FOR A PARTICULAR PURPOSE AND
NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE
LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER IN AN ACTION
OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION
WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.',
            'is_enabled' => true, 'reuse_approved' => true,
        ]);

        PromptSource::firstOrCreate(['url' => 'https://github.com/buildwizai/the-prompt-collections'], [
            'name' => 'The Prompt Collection', 'license' => 'MIT',
            'license_notes' => 'MIT License

Copyright (c) 2024 The Prompt Collection

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
SOFTWARE.',
            'is_enabled' => true, 'reuse_approved' => true,
        ]);
    }
}
