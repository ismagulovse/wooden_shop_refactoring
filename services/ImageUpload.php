<?php

class ImageUpload
{
    public function upload(array $files): iterable
    {
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0775, true);
        }

        return $this->paths($files);
    }

    private function paths(array $files): Generator
    {
        for ($i = 0; $i < count($files['name']); $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            $tmp = $files['tmp_name'][$i];
            $name = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($files['name'][$i]));
            $filename = uniqid('p_', true) . '_' . $name;
            $target = UPLOAD_DIR . '/' . $filename;

            if (move_uploaded_file($tmp, $target)) {
                yield $i + 1 => UPLOAD_URL . '/' . $filename;
            }
        }
    }
}
