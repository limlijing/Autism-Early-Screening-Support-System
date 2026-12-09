<?php
include "../routine/includes/functions.php";

$child = getChild();

if (!isset($_SESSION["mchatr_answers"])) {
    $_SESSION["mchatr_answers"] = [];
}

$questions = [
    "Sekiranya anda menuding ke arah sesuatu di bilik, adakah anak anda
memandang ke arahnya?
(CONTOHNYA, sekiranya anda menuding ke arah mainan atau
haiwan, adakah anak anda memandang ke arah mainan atau haiwan
tersebut?)",
    "Pernahkah anda terfikir bahawa anak anda mungkin menghadapi
masalah pendengaran?",
    "Adakah anak anda gemar berolok-olok sambil bermain?
(CONTOHNYA, gemar berolok-olok minum dari cawan kosong, olokolok
bercakap melalui telefon atau olok-olok menyuapkan anak patung
atau mainannya?)",
    "Adakah anak anda gemar memanjat? (CONTOHNYA, perabot,
peralatan taman permainan, atau tangga)",
    "Adakah anak anda gemar mengerakkan jarinya pada mata dengan cara
yang pelik? (CONTOHNYA, kerap menggerak-gerakkan jari dekat pada
matanya?)",
    "Adakah anak anda meminta sesuatu dengan menuding satu jari
sahaja? (CONTOHNYA, menuding ke arah makanan atau mainan yang
tidak dapat dicapainya?)",
    "Adakah anak anda menuding dengan satu jari sahaja apabila menunjuk
ke arah sesuatu yang menarik minatnya? (CONTOHNYA, apabila
menunjuk ke arah kapal terbang di langit atau lori di jalan raya)",
    "Adakah anak anda berminat dengan kanak-kanak lain? (CONTOHNYA,
adakah anak anda memerhati, senyum atau menuju ke arah kanakkanak
lain?)",
    "Adakah anak anda gemar menunjukkan sesuatu dengan membawa
dan menunjukkannya kepada anda- bukan untuk meminta bantuan,
tetapi sekadar ingin berkongsi? (CONTOHNYA, bunga, anak patung
atau mainan)",
    "Adakah anak anda bertindak balas apabila namanya dipanggil?
(CONTOHNYA, adakah dia mendongak, mengomel atau berhenti
melakukan sesuatu apabila namanya dipanggil?)",
    "Adakah anak anda membalas senyuman anda?",
    "Adakah anak anda terganggu dengan bunyi bising di rumah?
(CONTOHNYA, adakah dia menjerit atau menangis apabila mendengar
bunyi penyedut vakum atau muzik yang kuat?)",
    "Adakah anak anda mampu berjalan?",
    "Adakah anak anda memerhatikan anda sewaktu anda bercakap serta
bermain dengannya atau memakaikannya baju?",
    "Adakah anak anda cuba meniru perbuatan anda? (CONTOHNYA,
melambai, bertepuk atau membuat sebarang bunyi?)",
    "Apabila anda berpaling ke arah sesuatu, adakah anak anda turut
berpaling sama?",
    "Adakah anak anda cuba menarik perhatian anda untuk melihat ke
arahnya? (CONTOHNYA, adakah dia melihat ke arah anda untuk
mendapatkan pujian, atau berkata 'tengoklah, ibu/ayah'?)",
    "Adakah anak anda berupaya memahami arahan anda? (CONTOHNYA,
tanpa anda menuding jari, dapatkah dia memahami arahan seperti
'letakkan buku di atas kerusi' atau 'ambilkan ibu/ayah selimut itu'?)",
    "Apabila berdepan dengan sesuatu yang baharu, adakah anak anda
melihat ke arah anda untuk melihat reaksi anda? (CONTOHNYA,
apabila dia mendengar bunyi yang pelik atau melihat mainan baharu,
adakah dia akan merenung wajah anda?)",
    "Adakah anak anda gemar pada aktiviti-aktiviti yang melibatkan
pergerakan? (CONTOHNYA, diayun atau dibuai sambil dipangku?)"
];

$step = isset($_GET["step"]) ? (int)$_GET["step"] : 1;

$progress = round(($step / count($questions)) * 100);

if ($step < 1) {
    $step = 1;
}

if ($step > count($questions)) {
    $step = count($questions);
}


$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $currentStep = (int)$_POST["step"];

    if (!isset($_POST["answer"])) {

        $error = "Please select Yes or No before continuing.";
    } else {

        $_SESSION["mchatr_answers"][$currentStep] =
            $_POST["answer"];

        $nextStep = $currentStep + 1;

        if ($currentStep >= count($questions)) {

            header("Location: result.php");
            exit;
        }

        header("Location: mchatr.php?step=" . $nextStep);
        exit;
    }
}

$question = $questions[$step - 1];

$savedAnswer =
    $_SESSION["mchatr_answers"][$step] ?? "";

?>

<!DOCTYPE html>
<html>

<head>
    <title>M-CHAT-R Question 1</title>
</head>

<body>

    <h1>M-CHAT-R Screening</h1>

    <p>
        Progress: <?php echo $progress; ?>%
    </p>

    <p>
        Child: <?php echo h($child["name"]); ?>
    </p>

    <hr>

    <h2>Question <?php echo $step; ?> of <?php echo count($questions); ?></h2>

    <p>
        <?php echo nl2br(h($question)); ?>
    </p>

    <?php if (!empty($error)): ?>

        <p style="color:red;">
            <?php echo $error; ?>
        </p>

    <?php endif; ?>

    <form action="" method="post">

        <input type="hidden"
            name="step"
            value="<?php echo $step; ?>">

        <label>
            <input
                type="radio"
                name="answer"
                value="yes"
                <?php echo $savedAnswer === "yes" ? "checked" : ""; ?>>
            Yes
        </label>

        <br><br>

        <label>
            <input
                type="radio"
                name="answer"
                value="no"
                <?php echo $savedAnswer === "no" ? "checked" : ""; ?>>
            No
        </label>

        <br><br>

        <?php if ($step > 1): ?>

            <a href="mchatr.php?step=<?php echo $step - 1; ?>">
                <button type="button">
                    Back
                </button>
            </a>

        <?php endif; ?>

        <button type="submit">

            <?php
            if ($step == count($questions)) {
                echo "Submit";
            } else {
                echo "Next";
            }
            ?>

        </button>

    </form>

</body>

</html>