set -eu
mkdir /tmp/isolated-directory
slapadd -f /case/ldap-fixture.conf -l /case/directory.ldif
slapd -f /case/ldap-fixture.conf -h 'ldap://127.0.0.1:10389'
i=0
while ! ldapsearch -x -H ldap://127.0.0.1:10389 -b dc=fixture,dc=test '(objectClass=*)' dn >/dev/null 2>&1; do
    i=$((i+1)); [ "$i" -le 20 ]; sleep 0.1
done
fail=0
num=0
while IFS= read -r filter; do
    num=$((num+1))
    rows=$(ldapsearch -LLL -x -H ldap://127.0.0.1:10389 -b dc=fixture,dc=test "$filter" displayName)
    names=$(printf '%s\n' "$rows" | sed -n 's/^displayName: //p' | sort | paste -sd ',' -)
    case "$num" in
        1) query='John'; expected='John Doe,John Wick';;
        2) query='John '; expected='John Doe,John Wick';;
        3) query='John D'; expected='John Doe';;
    esac
    if [ "$names" = "$expected" ]; then result=PASS; else result=FAIL; fail=1; fi
    printf '%s query="%s" filter="%s" expected="%s" actual="%s"\n' "$result" "$query" "$filter" "$expected" "$names"
done </case/filters.txt
[ "$num" -eq 3 ]
exit "$fail"
