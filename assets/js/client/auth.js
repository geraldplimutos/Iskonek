// Sign-up form: section choices follow the chosen program; both passwords must match.
const signup = document.getElementById('signupForm');
if (signup) {
    const { programs, perYear, selectedSection } = signup.dataset;
    const years = JSON.parse(programs);
    const program = signup.elements.program;
    const section = signup.elements.section;

    const fillSections = (selected = '') => {
        section.innerHTML = `<option value="" disabled selected>${years[program.value] ? 'Select section' : 'Select program first'}</option>`;
        for (let year = 1; year <= (years[program.value] || 0); year++) {
            for (let n = 1; n <= perYear; n++) {
                section.add(new Option(`${year}-${n}`, `${year}-${n}`, false, `${year}-${n}` === selected));
            }
        }
    };
    program.addEventListener('change', () => fillSections());
    fillSections(selectedSection);

    signup.elements.student_number.addEventListener('input', (e) => e.target.value = e.target.value.toUpperCase());

    const checkMatch = () => signup.elements.confirm_password.setCustomValidity(
        signup.elements.password.value === signup.elements.confirm_password.value ? '' : 'Passwords do not match.');
    signup.elements.password.addEventListener('input', checkMatch);
    signup.elements.confirm_password.addEventListener('input', checkMatch);
}
