#!/bin/bash


create_directories() {
    local project_name="$1"
    mkdir -p "$project_name/css/user" "$project_name/css/admin"
    mkdir -p "$project_name/img/avatars" "$project_name/img/buttons" "$project_name/img/products"
    mkdir -p "$project_name/js/validations" "$project_name/js/effects"
    mkdir -p "$project_name/tpl" "$project_name/php"
}

create_example_files() {
    local project_name="$1"
    touch "$project_name/css/user/estilo.css"
    touch "$project_name/css/admin/estilo.css"
    touch "$project_name/js/validations/login.js"
    touch "$project_name/js/validations/register.js"
    touch "$project_name/js/effects/panels.js"
    touch "$project_name/tpl/main.tpl"
    touch "$project_name/tpl/login.tpl"
    touch "$project_name/tpl/register.tpl"
    touch "$project_name/tpl/panel.tpl"
    touch "$project_name/tpl/profile.tpl"
    touch "$project_name/tpl/crud.tpl"
    touch "$project_name/php/create.php"
    touch "$project_name/php/read.php"
    touch "$project_name/php/update.php"
    touch "$project_name/php/delete.php"
    touch "$project_name/php/dbconect.php"
}

if [ -z "$1" ]; then
  echo "Error: No se especificó un nombre de proyecto."
  exit 1
fi

project_name="$1"

create_directories "$project_name"
create_example_files "$project_name"

cat <<EOF > "$project_name/index.php"
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>$project_name</title>
</head>
<body>
    <h1>Bienvenido a $project_name</h1>
    <p>Este es un proyecto de ejemplo con una estructura básica.</p>
</body>
</html>
EOF

echo "Se creó el proyecto $project_name, con ejemplos"
exit 0

