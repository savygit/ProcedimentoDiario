<?php
/**
 * VerificaUsaMySQLi.php
 *
 * Analisa o dcxirt.php do sistema e verifica o define "UsaMySQLi".
 * Regra:
 *    - Se existir, deve estar com false.
 *    - Se nao existir, deve ser gerada a linha: define ('UsaMySQLi', false);
 *
 * VERSAO 1: SOMENTE ANALISE. Nenhum arquivo e alterado.
 *    Mostra se o define existe e qual acao seria tomada.
 *
 * Uso:
 *    Navegador: http://.../VerificaUsaMySQLi.php  (analisa o dcxirt.php da mesma pasta)
 *    CLI......: php VerificaUsaMySQLi.php [caminho\dcxirt.php]
 */

$arquivo = dirname(__FILE__) . DIRECTORY_SEPARATOR . "dcxirt.php";
if ((PHP_SAPI == "cli") && (isset($argv[1])) && ($argv[1] != "")) {
   $arquivo = $argv[1];
}

$res = analisaUsaMySQLi($arquivo);
exibeResultadoUsaMySQLi($arquivo, $res);


/**
 * Analisa o arquivo e retorna um array com a situacao do define UsaMySQLi
 * e a acao que seria tomada (NENHUMA, ALTERAR, INSERIR ou ERRO).
 */
function analisaUsaMySQLi($arquivo)
{
   $res = array(
      "erro"        => "",
      "ocorrencias" => array(), // defines ativos: linha, texto, valor, novo
      "comentadas"  => array(), // defines em linha comentada (ignorados)
      "linhaFecha"  => 0,       // linha da ultima tag de fechamento do PHP (0 = nao tem)
      "acao"        => "",
      "detalhe"     => array()
   );

   if (!is_file($arquivo)) {
      $res["erro"] = "Arquivo nao encontrado.";
      $res["acao"] = "ERRO";
      return $res;
   }

   $conteudo = file_get_contents($arquivo);
   if ($conteudo === false) {
      $res["erro"] = "Nao foi possivel ler o arquivo.";
      $res["acao"] = "ERRO";
      return $res;
   }

   // define ('UsaMySQLi', <valor>);  -> aceita aspas simples/duplas e espacos variados
   $regex = "/define\s*\(\s*(['\"])UsaMySQLi\\1\s*,\s*(.+?)\s*\)\s*;/";

   $linhas = preg_split("/\r\n|\n|\r/", $conteudo);
   foreach ($linhas as $i => $linha) {
      $numLinha = $i + 1;

      if (strpos($linha, "?>") !== false) {
         $res["linhaFecha"] = $numLinha;
      }

      if (!preg_match($regex, $linha, $m)) {
         continue;
      }

      $item = array("linha" => $numLinha, "texto" => trim($linha), "valor" => trim($m[2]));

      $inicio = ltrim($linha);
      if ((substr($inicio, 0, 2) == "//") || (substr($inicio, 0, 1) == "#")
         || (substr($inicio, 0, 2) == "/*") || (substr($inicio, 0, 1) == "*")) {
         $res["comentadas"][] = $item;
         continue;
      }

      // como a linha ficaria com false (usado apenas para exibir)
      $item["novo"] = trim(preg_replace("/(define\s*\(\s*(['\"])UsaMySQLi\\2\s*,\s*)(.+?)(\s*\)\s*;)/",
         "\${1}false\${4}", $linha));
      $res["ocorrencias"][] = $item;
   }

   if (count($res["ocorrencias"]) == 0) {
      $res["acao"] = "INSERIR";
      if ($res["linhaFecha"] > 0) {
         $res["detalhe"][] = "Inserir \"define ('UsaMySQLi', false);\" antes da linha "
            . $res["linhaFecha"] . " (?>).";
      } else {
         $res["detalhe"][] = "Inserir \"define ('UsaMySQLi', false);\" no final do arquivo.";
      }
      return $res;
   }

   $alterar = array();
   foreach ($res["ocorrencias"] as $oc) {
      if (strtolower($oc["valor"]) != "false") {
         $alterar[] = $oc;
      }
   }

   if (count($alterar) == 0) {
      $res["acao"] = "NENHUMA";
      $res["detalhe"][] = "O define ja existe com false.";
   } else {
      $res["acao"] = "ALTERAR";
      foreach ($alterar as $oc) {
         $res["detalhe"][] = "Linha " . $oc["linha"] . ": \"" . $oc["texto"] . "\" -> \"" . $oc["novo"] . "\"";
      }
   }

   if (count($res["ocorrencias"]) > 1) {
      $res["detalhe"][] = "AVISO: o define aparece " . count($res["ocorrencias"])
         . " vezes. O PHP considera apenas o primeiro.";
   }

   return $res;
}

/**
 * Exibe o resultado da analise (texto no CLI, <pre> no navegador)
 */
function exibeResultadoUsaMySQLi($arquivo, $res)
{
   $t = array();
   $t[] = "Verificacao do define UsaMySQLi (SOMENTE ANALISE - nenhum arquivo foi alterado)";
   $t[] = str_repeat("-", 78);
   $t[] = "Arquivo....: " . $arquivo;

   if ($res["erro"] != "") {
      $t[] = "Erro.......: " . $res["erro"];
   } else {
      $existe = "NAO";
      if (count($res["ocorrencias"]) > 0) {
         $existe = "SIM";
      }
      $t[] = "Existe.....: " . $existe;
      foreach ($res["ocorrencias"] as $oc) {
         $t[] = "   Linha " . $oc["linha"] . ": " . $oc["texto"] . "   (valor atual: " . $oc["valor"] . ")";
      }
      if (count($res["comentadas"]) > 0) {
         $t[] = "Comentadas.: (ignoradas)";
         foreach ($res["comentadas"] as $oc) {
            $t[] = "   Linha " . $oc["linha"] . ": " . $oc["texto"];
         }
      }
   }

   $t[] = "Acao.......: " . $res["acao"];
   foreach ($res["detalhe"] as $d) {
      $t[] = "   " . $d;
   }

   $texto = implode("\n", $t) . "\n";

   if (PHP_SAPI == "cli") {
      echo $texto;
   } else {
      echo "<pre>" . htmlspecialchars($texto, ENT_QUOTES, "ISO-8859-1") . "</pre>";
   }
}
?>
