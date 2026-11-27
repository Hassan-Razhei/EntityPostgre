<?php

namespace App\Services\Ai\Text;

use InvalidArgumentException;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Title;
use PhpOffice\PhpWord\IOFactory;
use RuntimeException;

class DocumentImportExtractor
{
    public function __construct(
        protected ArabicTextNormalizer $normalizer = new ArabicTextNormalizer(),
    ) {}

    public function extractFromPath(string $absolutePath): string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new InvalidArgumentException("الملف غير موجود أو غير قابل للقراءة: {$absolutePath}");
        }

        $extension = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'txt', 'md', 'markdown' => $this->normalizer->cleanForDisplayOrEmbedding((string) file_get_contents($absolutePath)),
            'html', 'htm' => $this->extractHtml((string) file_get_contents($absolutePath)),
            'docx' => $this->extractDocx($absolutePath),
            'pdf' => throw new RuntimeException('استخراج PDF يتطلب تفعيل خدمة Python/OCR في بيئة .venv (المرحلة القادمة للوسائط).'),
            default => throw new InvalidArgumentException("صيغة الملف غير مدعومة للاستخراج النصي: {$extension}"),
        };
    }

    protected function extractHtml(string $html): string
    {
        $html = preg_replace('/<\/(p|div|h[1-6]|li|blockquote|tr)>/i', "\n", $html) ?? $html;
        $html = preg_replace('/<br\s*\/?>/i', "\n", $html) ?? $html;

        return $this->normalizer->cleanForDisplayOrEmbedding(strip_tags($html));
    }

    protected function extractDocx(string $path): string
    {
        $phpWord = IOFactory::load($path, 'Word2007');
        $lines = [];

        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                $text = $this->extractPhpWordElement($element);
                if ($text !== '') {
                    $lines[] = $text;
                }
            }
        }

        return $this->normalizer->cleanForDisplayOrEmbedding(implode("\n\n", $lines));
    }

    protected function extractPhpWordElement(object $element): string
    {
        if ($element instanceof Text) {
            return (string) $element->getText();
        }

        if ($element instanceof Title) {
            /** @var mixed $titleText */
            $titleText = $element->getText();
            if (is_string($titleText)) {
                return "## {$titleText}";
            }
            if (is_object($titleText)) {
                return '## ' . $this->extractPhpWordElement($titleText);
            }
        }

        if ($element instanceof ListItem) {
            return '- ' . $this->extractPhpWordElement($element->getTextObject());
        }

        if ($element instanceof TextRun) {
            $parts = [];
            foreach ($element->getElements() as $child) {
                $parts[] = $this->extractPhpWordElement($child);
            }
            return trim(implode('', $parts));
        }

        if ($element instanceof AbstractContainer) {
            $parts = [];
            foreach ($element->getElements() as $child) {
                $extracted = $this->extractPhpWordElement($child);
                if ($extracted !== '') {
                    $parts[] = $extracted;
                }
            }
            return implode("\n", $parts);
        }

        if ($element instanceof Table) {
            $rows = [];
            foreach ($element->getRows() as $row) {
                $cells = [];
                foreach ($row->getCells() as $cell) {
                    $cells[] = $this->extractPhpWordElement($cell);
                }
                $line = trim(implode(' | ', array_filter($cells)));
                if ($line !== '') {
                    $rows[] = $line;
                }
            }
            return implode("\n", $rows);
        }

        return '';
    }
}
