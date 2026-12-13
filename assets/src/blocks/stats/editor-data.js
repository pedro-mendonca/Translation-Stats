/**
 * Editor data: the languages, the site language, the installed plugins and themes, and the installed WordPress version name and subprojects.
 *
 * @since 2.1.1
 * @since 2.2.0 Added the installed WordPress version name and subprojects, and the cached WordPress version projects.
 *
 * @type {{languages: Array<{value: string, label: string, name: string}>, siteLanguage: string, plugins: Array<{value: string, label: string}>, themes: Array<{value: string, label: string}>, core: {name: string, subprojects: Array<{slug: string, name: string}>, versions: Array<{value: string, label: string}>}}}
 */
const editorData = window.tstatsBlock || {
	languages: [],
	siteLanguage: '',
	plugins: [],
	themes: [],
	core: { name: 'WordPress', subprojects: [], versions: [] },
};

export default editorData;
