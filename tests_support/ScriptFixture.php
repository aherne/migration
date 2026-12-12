<?php

namespace Test\Lucinda\Migration\Support;

/**
 * Owns one disposable migration file for namespace and legacy-loader checks
 */
final class ScriptFixture
{
    /** Private directory removed when the fixture closes */
    private string $folder;

    /** Filename stem retained as the migration ledger key */
    private string $name;

    /**
     * Writes a valid zero-argument Script with an optional namespace
     *
     * @param string $namespace Namespace or empty string for a legacy script
     */
    public function __construct(string $namespace = 'Fixture\Migrations')
    {
        $suffix = bin2hex(random_bytes(8));
        $this->folder = sys_get_temp_dir() . '/lucinda-script-' . $suffix;
        $this->name = 'Version' . $suffix;
        mkdir($this->folder, 0700);
        $source = "<?php\n";
        if ($namespace !== '') {
            $source .= "namespace " . $namespace . ";\n";
        }
        $source .= 'final class ' . $this->name
            . " implements \\Lucinda\\Migration\\Script\n{\n"
            . "    public function up(): void\n    {\n    }\n"
            . "    public function down(): void\n    {\n    }\n}\n";
        file_put_contents($this->getPath(), $source);
    }

    /**
     * Returns the file to pass to ScriptLoader
     *
     * @return string Absolute temporary migration path
     */
    public function getPath(): string
    {
        return $this->folder . '/' . $this->name . '.php';
    }

    /**
     * Returns the expected ledger key
     *
     * @return string Filename stem without the PHP namespace
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Removes only the file and directory owned by this fixture
     */
    public function __destruct()
    {
        unlink($this->getPath());
        rmdir($this->folder);
    }
}
